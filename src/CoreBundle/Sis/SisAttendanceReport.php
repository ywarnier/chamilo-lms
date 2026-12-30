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
use Doctrine\ORM\EntityManagerInterface;

/**
 * Attendance summary from Chamilo's existing c_attendance_sheet rows.
 * No separate SIS attendance store is written.
 */
final readonly class SisAttendanceReport
{
    public function __construct(
        private SisPersonRepository $personRepository,
        private UsergroupRepository $usergroupRepository,
        private EntityManagerInterface $entityManager,
    ) {}

    /**
     * @return array<string, mixed>
     */
    public function build(?string $from, ?string $to, ?int $classId = null): array
    {
        $fromDate = $this->parseDate($from) ?? (new DateTime('first day of January this year'))->format('Y-m-d');
        $toDate = $this->parseDate($to) ?? (new DateTime('today'))->format('Y-m-d');

        $classUserIds = null;
        $classTitle = null;
        if (null !== $classId && $classId > 0) {
            $classUserIds = $this->classMemberIds($classId);
            $group = $this->usergroupRepository->find($classId);
            $classTitle = $group instanceof Usergroup ? $group->getTitle() : null;
        }

        $students = [];
        foreach ($this->students() as $person) {
            $userId = (int) $person->getUser()->getId();
            if (null !== $classUserIds && !\in_array($userId, $classUserIds, true)) {
                continue;
            }
            $students[$userId] = $person;
        }

        $totals = [
            'present' => 0,
            'absent' => 0,
            'justified' => 0,
            'late' => 0,
            'sheets' => 0,
        ];
        $byStudent = [];
        foreach ($students as $userId => $person) {
            $byStudent[$userId] = [
                'userId' => $userId,
                'lastname' => $person->getUser()->getLastname(),
                'firstname' => $person->getUser()->getFirstname(),
                'studentNumber' => $person->getStudentNumber(),
                'classes' => $this->classTitles($person->getUser()),
                'present' => 0,
                'absent' => 0,
                'justified' => 0,
                'late' => 0,
                'sheets' => 0,
            ];
        }

        if ([] !== $students) {
            $rows = $this->entityManager->createQueryBuilder()
                ->select('IDENTITY(s.user) AS userId', 's.presence AS presence')
                ->from(CAttendanceSheet::class, 's')
                ->innerJoin('s.attendanceCalendar', 'c')
                ->andWhere('c.dateTime >= :from')
                ->andWhere('c.dateTime <= :to')
                ->andWhere('s.user IN (:users)')
                ->setParameter('from', $fromDate.' 00:00:00')
                ->setParameter('to', $toDate.' 23:59:59')
                ->setParameter('users', array_keys($students))
                ->getQuery()
                ->getArrayResult()
            ;

            foreach ($rows as $row) {
                $userId = (int) $row['userId'];
                if (!isset($byStudent[$userId])) {
                    continue;
                }
                $presence = (int) $row['presence'];
                ++$byStudent[$userId]['sheets'];
                ++$totals['sheets'];
                if (CAttendanceSheet::ABSENT === $presence) {
                    ++$byStudent[$userId]['absent'];
                    ++$totals['absent'];
                } elseif (CAttendanceSheet::ABSENT_BUT_JUSTIFIED === $presence) {
                    ++$byStudent[$userId]['justified'];
                    ++$totals['justified'];
                } else {
                    ++$byStudent[$userId]['present'];
                    ++$totals['present'];
                    if (\in_array($presence, [
                        CAttendanceSheet::LATE_LESS_THAN_15_MINUTES,
                        CAttendanceSheet::LATE_MORE_THAN_15_MINUTES,
                    ], true)) {
                        ++$byStudent[$userId]['late'];
                        ++$totals['late'];
                    }
                }
            }
        }

        $byClass = [];
        foreach ($byStudent as $row) {
            $titles = $row['classes'] ?: ['unset'];
            foreach ($titles as $title) {
                if (!isset($byClass[$title])) {
                    $byClass[$title] = ['present' => 0, 'absent' => 0, 'justified' => 0, 'late' => 0, 'sheets' => 0];
                }
                $byClass[$title]['present'] += $row['present'];
                $byClass[$title]['absent'] += $row['absent'];
                $byClass[$title]['justified'] += $row['justified'];
                $byClass[$title]['late'] += $row['late'];
                $byClass[$title]['sheets'] += $row['sheets'];
            }
        }
        ksort($byClass);

        return [
            'from' => $fromDate,
            'to' => $toDate,
            'classId' => $classId,
            'classTitle' => $classTitle,
            'totals' => $totals,
            'byClass' => $byClass,
            'students' => array_values($byStudent),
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
