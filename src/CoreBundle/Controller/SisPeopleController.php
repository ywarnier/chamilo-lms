<?php

declare(strict_types=1);

/* For licensing terms, see /license.txt */

namespace Chamilo\CoreBundle\Controller;

use Chamilo\CoreBundle\Entity\AccessUrlRelUser;
use Chamilo\CoreBundle\Entity\SisGuardian;
use Chamilo\CoreBundle\Entity\SisOrganisation;
use Chamilo\CoreBundle\Entity\SisPerson;
use Chamilo\CoreBundle\Entity\User;
use Chamilo\CoreBundle\Entity\UserAuthSource;
use Chamilo\CoreBundle\Entity\Usergroup;
use Chamilo\CoreBundle\Entity\UsergroupRelUser;
use Chamilo\CoreBundle\Helpers\AccessUrlHelper;
use Chamilo\CoreBundle\Helpers\UserHelper;
use Chamilo\CoreBundle\Repository\Node\UsergroupRepository;
use Chamilo\CoreBundle\Repository\Node\UserRepository;
use Chamilo\CoreBundle\Repository\SisGuardianRepository;
use Chamilo\CoreBundle\Repository\SisOrganisationRepository;
use Chamilo\CoreBundle\Repository\SisPersonRepository;
use Chamilo\CoreBundle\Sis\BelgianNationalNumber;
use Chamilo\CoreBundle\Sis\SisAccess;
use Chamilo\CoreBundle\Sis\SisConfig;
use DateTime;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpKernel\Exception\BadRequestHttpException;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;
use Symfony\Component\Routing\Attribute\Route;

/**
 * People API of the SIS: students, staff, guardians and classes.
 */
final class SisPeopleController extends BaseController
{
    public function __construct(
        private readonly SisAccess $sisAccess,
        private readonly SisConfig $sisConfig,
        private readonly SisPersonRepository $personRepository,
        private readonly SisGuardianRepository $guardianRepository,
        private readonly SisOrganisationRepository $organisationRepository,
        private readonly UserRepository $userRepository,
        private readonly UsergroupRepository $usergroupRepository,
        private readonly UserHelper $userHelper,
        private readonly AccessUrlHelper $accessUrlHelper,
        private readonly EntityManagerInterface $entityManager,
    ) {}

    #[Route('/sis-data/users', name: 'sis_users_search', methods: ['GET'])]
    public function searchUsers(Request $request): JsonResponse
    {
        $this->sisAccess->denyUnlessManager();
        session_write_close();

        $kind = (string) $request->query->get('kind', 'student');
        if (!\in_array($kind, ['student', 'staff', 'guardian', 'guardian_link'], true)) {
            throw new BadRequestHttpException('Unknown people kind.');
        }
        $keyword = trim((string) $request->query->get('q', ''));
        if (\strlen($keyword) < 2) {
            return $this->json(['items' => []]);
        }

        $qb = $this->userRepository->createQueryBuilder('u')
            ->andWhere('u.active = :active')
            ->andWhere('u.firstname LIKE :kw OR u.lastname LIKE :kw OR u.username LIKE :kw')
            ->setParameter('active', User::ACTIVE)
            ->setParameter('kw', '%'.$keyword.'%')
            ->orderBy('u.lastname', 'ASC')
            ->addOrderBy('u.firstname', 'ASC')
            ->setMaxResults(20)
        ;

        if ('guardian_link' === $kind) {
            $studentId = (int) $request->query->get('student', 0);
            if ($studentId > 0) {
                $qb->andWhere('u.id != :studentId')->setParameter('studentId', $studentId);
                $qb->andWhere('NOT EXISTS (SELECT 1 FROM '.SisGuardian::class.' g WHERE g.guardian = u AND IDENTITY(g.student) = :linkedStudent)')
                    ->setParameter('linkedStudent', $studentId)
                ;
            }
        } else {
            $flag = match ($kind) {
                'staff' => 'p.staff = true',
                'guardian' => 'p.guardian = true',
                default => 'p.student = true',
            };
            $qb->andWhere('NOT EXISTS (SELECT 1 FROM '.SisPerson::class.' p WHERE p.user = u AND '.$flag.')');
        }

        $items = [];
        foreach ($qb->getQuery()->getResult() as $user) {
            if ($user instanceof User) {
                $items[] = [
                    'id' => $user->getId(),
                    'username' => $user->getUsername(),
                    'firstname' => $user->getFirstname(),
                    'lastname' => $user->getLastname(),
                    'email' => $user->getEmail(),
                    'label' => trim($user->getFirstname().' '.$user->getLastname()).' ('.$user->getUsername().')',
                ];
            }
        }

        return $this->json(['items' => $items]);
    }

    #[Route('/sis-data/organisations', name: 'sis_organisations_list', methods: ['GET'])]
    public function listOrganisations(Request $request): JsonResponse
    {
        $this->sisAccess->denyUnlessManager();
        session_write_close();

        $keyword = trim((string) $request->query->get('q', ''));
        $qb = $this->organisationRepository->createQueryBuilder('o')->orderBy('o.name', 'ASC');
        if ('' !== $keyword) {
            $qb->andWhere('o.name LIKE :kw OR o.code LIKE :kw')->setParameter('kw', '%'.$keyword.'%');
        }
        $items = [];
        foreach ($qb->getQuery()->getResult() as $organisation) {
            if ($organisation instanceof SisOrganisation) {
                $items[] = $this->serializeOrganisation($organisation);
            }
        }

        return $this->json(['items' => $items]);
    }

    #[Route('/sis-data/organisations', name: 'sis_organisations_create', methods: ['POST'])]
    public function createOrganisation(Request $request): JsonResponse
    {
        $this->sisAccess->denyUnlessManager();
        $payload = $this->readJson($request);
        $name = trim((string) ($payload['name'] ?? ''));
        if ('' === $name) {
            throw new BadRequestHttpException('An organisation name is required.');
        }
        $organisation = (new SisOrganisation())
            ->setName($name)
            ->setCode($this->nullableString($payload['code'] ?? null))
        ;
        $organisation->touch($this->userHelper->getCurrent());
        $this->entityManager->persist($organisation);
        $this->entityManager->flush();
        session_write_close();

        return $this->json($this->serializeOrganisation($organisation), 201);
    }

    #[Route('/sis-data/people', name: 'sis_people_list', methods: ['GET'])]
    public function listPeople(Request $request): JsonResponse
    {
        $this->sisAccess->denyUnlessManager();
        session_write_close();

        $kind = (string) $request->query->get('kind', 'student');
        if (!\in_array($kind, ['student', 'staff', 'guardian'], true)) {
            throw new BadRequestHttpException('Unknown people kind.');
        }

        $keyword = trim((string) $request->query->get('q', ''));
        $urlId = (int) $request->query->get('url', 0);

        $qb = $this->personRepository->createQueryBuilder('p')
            ->innerJoin('p.user', 'u')
            ->addSelect('u')
            ->orderBy('u.lastname', 'ASC')
            ->addOrderBy('u.firstname', 'ASC')
        ;
        match ($kind) {
            'staff' => $qb->andWhere('p.staff = true'),
            'guardian' => $qb->andWhere('p.guardian = true'),
            default => $qb->andWhere('p.student = true'),
        };
        if ('' !== $keyword) {
            $qb->andWhere('u.firstname LIKE :kw OR u.lastname LIKE :kw OR u.username LIKE :kw OR p.studentNumber LIKE :kw OR p.staffNumber LIKE :kw OR p.nationalRegisterNumber LIKE :kw OR p.cfwbId LIKE :kw')
                ->setParameter('kw', '%'.$keyword.'%')
            ;
        }
        if ($urlId > 0) {
            $qb->andWhere('EXISTS (SELECT 1 FROM '.AccessUrlRelUser::class.' au WHERE au.user = u AND IDENTITY(au.url) = :urlId)')
                ->setParameter('urlId', $urlId)
            ;
        }

        $items = [];
        foreach ($qb->getQuery()->getResult() as $person) {
            if ($person instanceof SisPerson) {
                $items[] = $this->serializePerson($person);
            }
        }

        return $this->json(['items' => $items]);
    }

    #[Route('/sis-data/people/{id}', name: 'sis_people_get', requirements: ['id' => '\d+'], methods: ['GET'])]
    public function getPerson(int $id): JsonResponse
    {
        $this->sisAccess->denyUnlessManager();
        session_write_close();

        return $this->json($this->serializePerson($this->requirePerson($id), true));
    }

    #[Route('/sis-data/people', name: 'sis_people_create', methods: ['POST'])]
    public function createPerson(Request $request): JsonResponse
    {
        $this->sisAccess->denyUnlessManager();
        $payload = $this->readJson($request);
        $person = $this->savePerson(new SisPerson(), $payload, true);
        session_write_close();

        return $this->json($this->serializePerson($person, true), 201);
    }

    #[Route('/sis-data/people/{id}', name: 'sis_people_update', requirements: ['id' => '\d+'], methods: ['PUT', 'PATCH'])]
    public function updatePerson(int $id, Request $request): JsonResponse
    {
        $this->sisAccess->denyUnlessManager();
        $person = $this->requirePerson($id);
        $this->savePerson($person, $this->readJson($request), false);
        session_write_close();

        return $this->json($this->serializePerson($person, true));
    }

    #[Route('/sis-data/people/{id}', name: 'sis_people_delete', requirements: ['id' => '\d+'], methods: ['DELETE'])]
    public function deletePerson(int $id): JsonResponse
    {
        $this->sisAccess->denyUnlessManager();
        $person = $this->requirePerson($id);
        $this->entityManager->remove($person);
        $this->entityManager->flush();
        session_write_close();

        return $this->json(['deleted' => true]);
    }

    #[Route('/sis-data/guardians', name: 'sis_guardians_list', methods: ['GET'])]
    public function listGuardians(Request $request): JsonResponse
    {
        $this->sisAccess->denyUnlessManager();
        session_write_close();

        $studentId = (int) $request->query->get('student', 0);
        $qb = $this->guardianRepository->createQueryBuilder('g')
            ->innerJoin('g.guardian', 'gu')
            ->innerJoin('g.student', 'su')
            ->addSelect('gu', 'su')
            ->orderBy('su.lastname', 'ASC')
        ;
        if ($studentId > 0) {
            $qb->andWhere('su.id = :studentId')->setParameter('studentId', $studentId);
        }

        $items = [];
        foreach ($qb->getQuery()->getResult() as $link) {
            if ($link instanceof SisGuardian) {
                $items[] = $this->serializeGuardian($link);
            }
        }

        return $this->json(['items' => $items]);
    }

    #[Route('/sis-data/guardians', name: 'sis_guardians_create', methods: ['POST'])]
    public function createGuardian(Request $request): JsonResponse
    {
        $this->sisAccess->denyUnlessManager();
        $payload = $this->readJson($request);
        $guardianUser = $this->resolveGuardianUser($payload);
        $studentUser = $this->requireUser((int) ($payload['studentUserId'] ?? 0));
        if ($guardianUser->getId() === $studentUser->getId()) {
            throw new BadRequestHttpException('A guardian cannot be the same user as the student.');
        }

        $link = (new SisGuardian())
            ->setGuardian($guardianUser)
            ->setStudent($studentUser)
            ->setRelationshipType($this->stringOrDefault($payload['relationshipType'] ?? null, 'parent'))
            ->setPayer((bool) ($payload['payer'] ?? false))
            ->setPayerShare(isset($payload['payerShare']) ? (float) $payload['payerShare'] : null)
        ;
        $link->touch($this->userHelper->getCurrent());
        $this->markPersonFlag($guardianUser, 'guardian');
        $this->markPersonFlag($studentUser, 'student');
        $this->entityManager->persist($link);
        $this->entityManager->flush();
        session_write_close();

        return $this->json($this->serializeGuardian($link), 201);
    }

    #[Route('/sis-data/guardians/{id}', name: 'sis_guardians_update', requirements: ['id' => '\d+'], methods: ['PUT', 'PATCH'])]
    public function updateGuardian(int $id, Request $request): JsonResponse
    {
        $this->sisAccess->denyUnlessManager();
        $link = $this->guardianRepository->find($id);
        if (!$link instanceof SisGuardian) {
            throw new NotFoundHttpException();
        }
        $payload = $this->readJson($request);
        if (isset($payload['relationshipType'])) {
            $link->setRelationshipType($this->stringOrDefault($payload['relationshipType'], 'parent'));
        }
        if (\array_key_exists('payer', $payload)) {
            $link->setPayer((bool) $payload['payer']);
        }
        if (\array_key_exists('payerShare', $payload)) {
            $link->setPayerShare(null === $payload['payerShare'] ? null : (float) $payload['payerShare']);
        }
        $link->touch($this->userHelper->getCurrent());
        $this->entityManager->flush();
        session_write_close();

        return $this->json($this->serializeGuardian($link));
    }

    #[Route('/sis-data/guardians/{id}', name: 'sis_guardians_delete', requirements: ['id' => '\d+'], methods: ['DELETE'])]
    public function deleteGuardian(int $id): JsonResponse
    {
        $this->sisAccess->denyUnlessManager();
        $link = $this->guardianRepository->find($id);
        if (!$link instanceof SisGuardian) {
            throw new NotFoundHttpException();
        }
        $this->entityManager->remove($link);
        $this->entityManager->flush();
        session_write_close();

        return $this->json(['deleted' => true]);
    }

    #[Route('/sis-data/classes', name: 'sis_classes_list', methods: ['GET'])]
    public function listClasses(Request $request): JsonResponse
    {
        $this->sisAccess->denyUnlessManager();
        session_write_close();

        $keyword = trim((string) $request->query->get('q', ''));
        $qb = $this->usergroupRepository->createQueryBuilder('g')
            ->andWhere('g.groupType = :type')
            ->setParameter('type', Usergroup::NORMAL_CLASS)
            ->orderBy('g.title', 'ASC')
        ;
        if ('' !== $keyword) {
            $qb->andWhere('g.title LIKE :kw')->setParameter('kw', '%'.$keyword.'%');
        }

        $items = [];
        foreach ($qb->getQuery()->getResult() as $group) {
            if ($group instanceof Usergroup) {
                $items[] = $this->serializeClass($group);
            }
        }

        return $this->json(['items' => $items]);
    }

    #[Route('/sis-data/classes/{id}', name: 'sis_classes_get', requirements: ['id' => '\d+'], methods: ['GET'])]
    public function getClass(int $id): JsonResponse
    {
        $this->sisAccess->denyUnlessManager();
        session_write_close();

        return $this->json($this->serializeClass($this->requireClass($id), true));
    }

    #[Route('/sis-data/classes', name: 'sis_classes_create', methods: ['POST'])]
    public function createClass(Request $request): JsonResponse
    {
        $this->sisAccess->denyUnlessManager();
        $payload = $this->readJson($request);
        $title = trim((string) ($payload['title'] ?? ''));
        if ('' === $title) {
            throw new BadRequestHttpException('A class title is required.');
        }

        $group = new Usergroup();
        $group->setTitle($title);
        $group->setDescription(isset($payload['description']) ? (string) $payload['description'] : '');
        $actor = $this->userHelper->getCurrent();
        if ($actor instanceof User) {
            $group->setCreator($actor);
        }
        $url = $this->accessUrlHelper->getCurrent();
        if (null !== $url) {
            $group->addAccessUrl($url);
        }
        $this->usergroupRepository->create($group);
        session_write_close();

        return $this->json($this->serializeClass($group, true), 201);
    }

    #[Route('/sis-data/classes/{id}', name: 'sis_classes_update', requirements: ['id' => '\d+'], methods: ['PUT', 'PATCH'])]
    public function updateClass(int $id, Request $request): JsonResponse
    {
        $this->sisAccess->denyUnlessManager();
        $group = $this->requireClass($id);
        $payload = $this->readJson($request);
        if (isset($payload['title'])) {
            $title = trim((string) $payload['title']);
            if ('' === $title) {
                throw new BadRequestHttpException('A class title is required.');
            }
            $group->setTitle($title);
        }
        if (\array_key_exists('description', $payload)) {
            $group->setDescription(null === $payload['description'] ? '' : (string) $payload['description']);
        }
        $this->usergroupRepository->update($group);
        session_write_close();

        return $this->json($this->serializeClass($group, true));
    }

    #[Route('/sis-data/classes/{id}/members', name: 'sis_classes_add_member', requirements: ['id' => '\d+'], methods: ['POST'])]
    public function addClassMember(int $id, Request $request): JsonResponse
    {
        $this->sisAccess->denyUnlessManager();
        $group = $this->requireClass($id);
        $payload = $this->readJson($request);
        $user = $this->requireUser((int) ($payload['userId'] ?? 0));
        foreach ($group->getUsers() as $rel) {
            if ($rel instanceof UsergroupRelUser && $rel->getUser()?->getId() === $user->getId()) {
                session_write_close();

                return $this->json($this->serializeClass($group, true));
            }
        }
        $rel = new UsergroupRelUser();
        $rel->setUser($user);
        $rel->setUsergroup($group);
        $rel->setRelationType(Usergroup::GROUP_USER_PERMISSION_READER);
        $this->entityManager->persist($rel);
        $this->entityManager->flush();
        $this->entityManager->refresh($group);
        session_write_close();

        return $this->json($this->serializeClass($group, true));
    }

    #[Route('/sis-data/classes/{id}/members/{userId}', name: 'sis_classes_remove_member', requirements: ['id' => '\d+', 'userId' => '\d+'], methods: ['DELETE'])]
    public function removeClassMember(int $id, int $userId): JsonResponse
    {
        $this->sisAccess->denyUnlessManager();
        $group = $this->requireClass($id);
        foreach ($group->getUsers() as $rel) {
            if ($rel instanceof UsergroupRelUser && (int) $rel->getUser()?->getId() === $userId) {
                $this->entityManager->remove($rel);
                $this->entityManager->flush();
                $this->entityManager->refresh($group);

                break;
            }
        }
        session_write_close();

        return $this->json($this->serializeClass($group, true));
    }

    /**
     * @param array<string, mixed> $payload
     */
    private function savePerson(SisPerson $person, array $payload, bool $creating): SisPerson
    {
        $kind = (string) ($payload['kind'] ?? 'student');
        if (!\in_array($kind, ['student', 'staff', 'guardian'], true)) {
            throw new BadRequestHttpException('Unknown people kind.');
        }

        if ($person->getId()) {
            $user = $person->getUser();
        } else {
            $user = $this->resolveUser($payload, $creating);
            $existing = $this->personRepository->findOneBy(['user' => $user]);
            if ($existing instanceof SisPerson) {
                $person = $existing;
            }
        }
        $person->setUser($user);
        if ('student' === $kind) {
            if ($creating && $person->getId() && $person->isStudent()) {
                throw new BadRequestHttpException('This user is already a SIS student.');
            }
            $person->setStudent(true);
        } elseif ('staff' === $kind) {
            if ($creating && $person->getId() && $person->isStaff()) {
                throw new BadRequestHttpException('This user is already a SIS staff member.');
            }
            $person->setStaff(true);
        } else {
            if ($creating && $person->getId() && $person->isGuardian()) {
                throw new BadRequestHttpException('This user is already a SIS guardian.');
            }
            $person->setGuardian(true);
        }

        $person->setStudentNumber($this->nullableString($payload['studentNumber'] ?? $person->getStudentNumber()));
        $person->setStaffNumber($this->nullableString($payload['staffNumber'] ?? $person->getStaffNumber()));
        $person->setJobTitle($this->nullableString($payload['jobTitle'] ?? $person->getJobTitle()));
        $person->setContractType($this->nullableString($payload['contractType'] ?? $person->getContractType()));
        $person->setCfwbId($this->nullableString($payload['cfwbId'] ?? $person->getCfwbId()));
        $person->setEnrolledAt($this->nullableDate($payload['enrolledAt'] ?? $person->getEnrolledAt()?->format('Y-m-d')));
        $person->setLeftAt($this->nullableDate($payload['leftAt'] ?? $person->getLeftAt()?->format('Y-m-d')));
        $person->setPupilStatus($this->allowedValue($payload['pupilStatus'] ?? $person->getPupilStatus(), ['regular', 'free']));
        $person->setEducationLevel($this->allowedValue($payload['educationLevel'] ?? $person->getEducationLevel(), ['nursery', 'primary', 'secondary', 'other']));
        $person->setImplantation($this->nullableString($payload['implantation'] ?? $person->getImplantation()));
        if (\array_key_exists('organisationId', $payload)) {
            $organisationId = (int) $payload['organisationId'];
            $person->setOrganisation($organisationId > 0 ? $this->requireOrganisation($organisationId) : null);
        }

        $register = BelgianNationalNumber::normalize(isset($payload['nationalRegisterNumber']) ? (string) $payload['nationalRegisterNumber'] : $person->getNationalRegisterNumber());
        if (null !== $register && 'be' === $this->sisConfig->getActiveCountryPackCode() && !BelgianNationalNumber::isValid($register)) {
            throw new BadRequestHttpException('The national register number is not valid.');
        }
        $person->setNationalRegisterNumber($register);

        $actor = $this->userHelper->getCurrent();
        $person->touch($actor);
        if ($creating) {
            $person->setCreatedBy($actor);
        }

        $this->entityManager->persist($person);
        $this->entityManager->flush();

        return $person;
    }

    /**
     * @param array<string, mixed> $payload
     */
    private function resolveUser(array $payload, bool $creating): User
    {
        $userId = (int) ($payload['userId'] ?? 0);
        if ($userId > 0) {
            $user = $this->requireUser($userId);
            if (User::ACTIVE !== $user->getActive()) {
                throw new BadRequestHttpException('Only an active user can be attached.');
            }

            return $user;
        }
        if (!$creating) {
            throw new BadRequestHttpException('A user is required.');
        }

        $username = trim((string) ($payload['username'] ?? ''));
        $email = trim((string) ($payload['email'] ?? ''));
        $firstname = trim((string) ($payload['firstname'] ?? ''));
        $lastname = trim((string) ($payload['lastname'] ?? ''));
        if ('' === $username || '' === $email || '' === $firstname || '' === $lastname) {
            throw new BadRequestHttpException('Username, email, first name and last name are required to create a user.');
        }

        $actor = $this->userHelper->getCurrent();
        $url = $this->accessUrlHelper->getCurrent();
        $user = $this->userRepository->createUser()
            ->setUsername($username)
            ->setEmail($email)
            ->setFirstname($firstname)
            ->setLastname($lastname)
            ->setStatus(User::ACTIVE)
            ->setPlainPassword(bin2hex(random_bytes(8)))
            ->setCreator($actor)
        ;
        if (null !== $url) {
            $user->setCurrentUrl($url);
            $user->addAuthSourceByAuthentication(UserAuthSource::PLATFORM, $url);
        }
        $user->addRole('ROLE_STUDENT');
        $this->userRepository->updateUser($user);

        return $user;
    }

    private function markPersonFlag(User $user, string $flag): void
    {
        $person = $this->personRepository->findOneBy(['user' => $user]);
        if (!$person instanceof SisPerson) {
            $person = (new SisPerson())->setUser($user);
        }
        if ('guardian' === $flag) {
            $person->setGuardian(true);
        } else {
            $person->setStudent(true);
        }
        $person->touch($this->userHelper->getCurrent());
        $this->entityManager->persist($person);
    }

    private function requirePerson(int $id): SisPerson
    {
        $person = $this->personRepository->find($id);
        if (!$person instanceof SisPerson) {
            throw new NotFoundHttpException();
        }

        return $person;
    }

    private function requireUser(int $id): User
    {
        $user = $this->userRepository->find($id);
        if (!$user instanceof User) {
            throw new NotFoundHttpException('User not found.');
        }

        return $user;
    }

    private function requireClass(int $id): Usergroup
    {
        $group = $this->usergroupRepository->find($id);
        if (!$group instanceof Usergroup) {
            throw new NotFoundHttpException();
        }

        return $group;
    }

    /**
     * @return array<string, mixed>
     */
    private function serializePerson(SisPerson $person, bool $details = false): array
    {
        $user = $person->getUser();
        $data = [
            'id' => $person->getId(),
            'userId' => $user->getId(),
            'username' => $user->getUsername(),
            'firstname' => $user->getFirstname(),
            'lastname' => $user->getLastname(),
            'email' => $user->getEmail(),
            'student' => $person->isStudent(),
            'staff' => $person->isStaff(),
            'guardian' => $person->isGuardian(),
            'studentNumber' => $person->getStudentNumber(),
            'staffNumber' => $person->getStaffNumber(),
            'jobTitle' => $person->getJobTitle(),
            'contractType' => $person->getContractType(),
            'nationalRegisterNumber' => $person->getNationalRegisterNumber(),
            'cfwbId' => $person->getCfwbId(),
            'organisationId' => $person->getOrganisation()?->getId(),
            'organisationName' => $person->getOrganisation()?->getName(),
            'enrolledAt' => $person->getEnrolledAt()?->format('Y-m-d'),
            'leftAt' => $person->getLeftAt()?->format('Y-m-d'),
            'pupilStatus' => $person->getPupilStatus(),
            'educationLevel' => $person->getEducationLevel(),
            'implantation' => $person->getImplantation(),
            'createdAt' => $person->getCreatedAt()->format('c'),
            'updatedAt' => $person->getUpdatedAt()->format('c'),
        ];
        if ($details) {
            $data['createdBy'] = $person->getCreatedBy()?->getUsername();
            $data['updatedBy'] = $person->getUpdatedBy()?->getUsername();
        }

        return $data;
    }

    /**
     * @return array<string, mixed>
     */
    private function serializeGuardian(SisGuardian $link): array
    {
        return [
            'id' => $link->getId(),
            'guardianUserId' => $link->getGuardian()->getId(),
            'guardianName' => trim($link->getGuardian()->getFirstname().' '.$link->getGuardian()->getLastname()),
            'studentUserId' => $link->getStudent()->getId(),
            'studentName' => trim($link->getStudent()->getFirstname().' '.$link->getStudent()->getLastname()),
            'relationshipType' => $link->getRelationshipType(),
            'payer' => $link->isPayer(),
            'payerShare' => $link->getPayerShare(),
            'createdAt' => $link->getCreatedAt()->format('c'),
            'updatedAt' => $link->getUpdatedAt()->format('c'),
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function serializeClass(Usergroup $group, bool $details = false): array
    {
        $data = [
            'id' => $group->getId(),
            'title' => $group->getTitle(),
            'description' => $group->getDescription(),
        ];
        if ($details) {
            $members = [];
            foreach ($group->getUsers() as $rel) {
                if ($rel instanceof UsergroupRelUser && $rel->getUser() instanceof User) {
                    $user = $rel->getUser();
                    $members[] = [
                        'userId' => $user->getId(),
                        'username' => $user->getUsername(),
                        'firstname' => $user->getFirstname(),
                        'lastname' => $user->getLastname(),
                    ];
                }
            }
            $data['members'] = $members;
        }

        return $data;
    }

    /**
     * @return array<string, mixed>
     */
    private function readJson(Request $request): array
    {
        $data = json_decode((string) $request->getContent(), true);

        return \is_array($data) ? $data : [];
    }

    /**
     * @param array<string, mixed> $payload
     */
    private function resolveGuardianUser(array $payload): User
    {
        $userId = (int) ($payload['guardianUserId'] ?? 0);
        if ($userId > 0) {
            return $this->requireUser($userId);
        }

        return $this->resolveUser([
            'username' => $payload['guardianUsername'] ?? $payload['username'] ?? '',
            'email' => $payload['guardianEmail'] ?? $payload['email'] ?? '',
            'firstname' => $payload['guardianFirstname'] ?? $payload['firstname'] ?? '',
            'lastname' => $payload['guardianLastname'] ?? $payload['lastname'] ?? '',
        ], true);
    }

    private function requireOrganisation(int $id): SisOrganisation
    {
        $organisation = $this->organisationRepository->find($id);
        if (!$organisation instanceof SisOrganisation) {
            throw new NotFoundHttpException('Organisation not found.');
        }

        return $organisation;
    }

    /**
     * @return array<string, mixed>
     */
    private function serializeOrganisation(SisOrganisation $organisation): array
    {
        return [
            'id' => $organisation->getId(),
            'name' => $organisation->getName(),
            'code' => $organisation->getCode(),
        ];
    }

    private function nullableDate(mixed $value): ?DateTime
    {
        if ($value instanceof DateTime) {
            return $value;
        }
        if (null === $value) {
            return null;
        }
        $string = trim((string) $value);
        if ('' === $string) {
            return null;
        }
        $date = DateTime::createFromFormat('Y-m-d', $string);
        if (!$date instanceof DateTime) {
            throw new BadRequestHttpException('Dates must use the YYYY-MM-DD format.');
        }
        $date->setTime(0, 0);

        return $date;
    }

    /**
     * @param list<string> $allowed
     */
    private function allowedValue(mixed $value, array $allowed): ?string
    {
        $string = $this->nullableString($value);
        if (null === $string) {
            return null;
        }
        if (!\in_array($string, $allowed, true)) {
            throw new BadRequestHttpException('Unknown value.');
        }

        return $string;
    }

    private function nullableString(mixed $value): ?string
    {
        if (null === $value) {
            return null;
        }
        $string = trim((string) $value);

        return '' === $string ? null : $string;
    }

    private function stringOrDefault(mixed $value, string $default): string
    {
        $string = trim((string) $value);

        return '' === $string ? $default : $string;
    }
}
