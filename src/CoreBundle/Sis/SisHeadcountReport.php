<?php

declare(strict_types=1);

/* For licensing terms, see /license.txt */

namespace Chamilo\CoreBundle\Sis;

use Chamilo\CoreBundle\Entity\SisPerson;
use Chamilo\CoreBundle\Entity\User;
use Chamilo\CoreBundle\Entity\Usergroup;
use Chamilo\CoreBundle\Entity\UsergroupRelUser;
use Chamilo\CoreBundle\Repository\Node\UsergroupRepository;
use Chamilo\CoreBundle\Repository\SisPersonRepository;
use Chamilo\CourseBundle\Entity\CAttendanceSheet;
use DateTime;
use DateTimeImmutable;
use Doctrine\ORM\EntityManagerInterface;

/**
 * School headcount as of a reference date.
 *
 * The FWB 15 January circular asks schools to list pupils regularly enrolled
 * on that date. This report applies only the facts the SIS stores: enrollment
 * and leaving dates, recorded regular/free status, class, level and implantation.
 * It does not decide NTPP or Cour des comptes eligibility.
 */
final readonly class SisHeadcountReport
{
    public function __construct(
        private SisPersonRepository $personRepository,
        private UsergroupRepository $usergroupRepository,
        private EntityManagerInterface $entityManager,
    ) {}

    /**
     * @return array<string, mixed>
     */
    public function build(?string $asOf, ?int $classId = null): array
    {
        $date = $this->parseDate($asOf) ?? $this->defaultCountDate();
        $neverPresent = $this->neverPresentUserIds($date);

        $classUserIds = null;
        if (null !== $classId && $classId > 0) {
            $classUserIds = $this->classMemberIds($classId);
        }

        $enrolled = [];
        $missingEnrollmentDate = [];
        $leftBefore = [];
        $byClass = [];
        $byLevel = [];
        $byImplantation = [];
        $regular = 0;
        $free = 0;
        $unsetStatus = 0;

        foreach ($this->students() as $person) {
            $user = $person->getUser();
            $userId = (int) $user->getId();
            if (null !== $classUserIds && !\in_array($userId, $classUserIds, true)) {
                continue;
            }

            $row = $this->row($person, $neverPresent);
            $enrolledAt = $person->getEnrolledAt();
            $leftAt = $person->getLeftAt();

            if (null === $enrolledAt) {
                $missingEnrollmentDate[] = $row;

                continue;
            }
            if ($enrolledAt->format('Y-m-d') > $date) {
                continue;
            }
            if (null !== $leftAt && $leftAt->format('Y-m-d') < $date) {
                $leftBefore[] = $row;

                continue;
            }

            $enrolled[] = $row;
            $status = $person->getPupilStatus();
            if ('regular' === $status) {
                ++$regular;
            } elseif ('free' === $status) {
                ++$free;
            } else {
                ++$unsetStatus;
            }

            foreach ($row['classes'] as $classTitle) {
                $byClass[$classTitle] = ($byClass[$classTitle] ?? 0) + 1;
            }
            $level = $person->getEducationLevel() ?: 'unset';
            $byLevel[$level] = ($byLevel[$level] ?? 0) + 1;
            $implantation = $person->getImplantation() ?: 'unset';
            $byImplantation[$implantation] = ($byImplantation[$implantation] ?? 0) + 1;
        }

        ksort($byClass);
        ksort($byLevel);
        ksort($byImplantation);

        return [
            'asOf' => $date,
            'enrolledCount' => \count($enrolled),
            'regularCount' => $regular,
            'freeCount' => $free,
            'unsetStatusCount' => $unsetStatus,
            'byClass' => $byClass,
            'byLevel' => $byLevel,
            'byImplantation' => $byImplantation,
            'enrolled' => $enrolled,
            'missingEnrollmentDate' => $missingEnrollmentDate,
            'leftBefore' => $leftBefore,
        ];
    }

    /**
     * @return list<SisPerson>
     */
    private function students(): array
    {
        $people = $this->personRepository->createQueryBuilder('p')
            ->innerJoin('p.user', 'u')
            ->addSelect('u')
            ->andWhere('p.student = true')
            ->orderBy('u.lastname', 'ASC')
            ->addOrderBy('u.firstname', 'ASC')
            ->getQuery()
            ->getResult()
        ;

        return array_values(array_filter($people, static fn (mixed $person): bool => $person instanceof SisPerson));
    }

    /**
     * @param array<int, true> $neverPresent
     *
     * @return array<string, mixed>
     */
    private function row(SisPerson $person, array $neverPresent): array
    {
        $user = $person->getUser();
        $userId = (int) $user->getId();

        return [
            'id' => $person->getId(),
            'userId' => $userId,
            'lastname' => $user->getLastname(),
            'firstname' => $user->getFirstname(),
            'studentNumber' => $person->getStudentNumber(),
            'pupilStatus' => $person->getPupilStatus(),
            'educationLevel' => $person->getEducationLevel(),
            'implantation' => $person->getImplantation(),
            'enrolledAt' => $person->getEnrolledAt()?->format('Y-m-d'),
            'leftAt' => $person->getLeftAt()?->format('Y-m-d'),
            'classes' => $this->classTitles($user),
            'neverPresent' => isset($neverPresent[$userId]),
        ];
    }

    /**
     * Pupils with at least one attendance sheet on or before the date, and no
     * present or late mark. Absence of attendance data is not treated as never present.
     *
     * @return array<int, true>
     */
    private function neverPresentUserIds(string $asOf): array
    {
        $rows = $this->entityManager->createQueryBuilder()
            ->select('IDENTITY(s.user) AS userId', 's.presence AS presence')
            ->from(CAttendanceSheet::class, 's')
            ->innerJoin('s.attendanceCalendar', 'c')
            ->andWhere('c.dateTime <= :asOf')
            ->setParameter('asOf', $asOf.' 23:59:59')
            ->getQuery()
            ->getArrayResult()
        ;

        $seen = [];
        $present = [];
        foreach ($rows as $row) {
            $userId = (int) $row['userId'];
            $seen[$userId] = true;
            $presence = (int) $row['presence'];
            if (\in_array($presence, [
                CAttendanceSheet::PRESENT,
                CAttendanceSheet::LATE_LESS_THAN_15_MINUTES,
                CAttendanceSheet::LATE_MORE_THAN_15_MINUTES,
            ], true)) {
                $present[$userId] = true;
            }
        }

        $never = [];
        foreach ($seen as $userId => $_) {
            if (!isset($present[$userId])) {
                $never[$userId] = true;
            }
        }

        return $never;
    }

    /**
     * @return list<int>
     */
    private function classMemberIds(int $classId): array
    {
        $group = $this->usergroupRepository->find($classId);
        if (!$group instanceof Usergroup) {
            return [];
        }
        $ids = [];
        foreach ($group->getUsers() as $rel) {
            if ($rel instanceof UsergroupRelUser && $rel->getUser() instanceof User) {
                $ids[] = (int) $rel->getUser()->getId();
            }
        }

        return $ids;
    }

    /**
     * @return list<string>
     */
    private function classTitles(User $user): array
    {
        $groups = $this->usergroupRepository->createQueryBuilder('g')
            ->innerJoin('g.users', 'rel')
            ->andWhere('g.groupType = :type')
            ->andWhere('rel.user = :user')
            ->setParameter('type', Usergroup::NORMAL_CLASS)
            ->setParameter('user', (int) $user->getId())
            ->orderBy('g.title', 'ASC')
            ->getQuery()
            ->getResult()
        ;
        $titles = [];
        foreach ($groups as $group) {
            if ($group instanceof Usergroup) {
                $titles[] = $group->getTitle();
            }
        }

        return $titles;
    }

    private function defaultCountDate(): string
    {
        $today = new DateTimeImmutable('today');
        $year = (int) $today->format('Y');
        $candidate = \sprintf('%d-01-15', $year);
        if ($today->format('Y-m-d') < $candidate) {
            return \sprintf('%d-01-15', $year - 1);
        }

        return $candidate;
    }

    private function parseDate(?string $value): ?string
    {
        if (null === $value || '' === trim($value)) {
            return null;
        }
        $date = DateTime::createFromFormat('Y-m-d', trim($value));
        if (!$date instanceof DateTime) {
            return null;
        }

        return $date->format('Y-m-d');
    }
}
