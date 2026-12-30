<?php

declare(strict_types=1);

/* For licensing terms, see /license.txt */

namespace Chamilo\Tests\CoreBundle\Controller;

use Chamilo\CoreBundle\Entity\Course;
use Chamilo\CoreBundle\Entity\User;
use Chamilo\CoreBundle\Repository\Node\CourseRepository;
use Chamilo\CoreBundle\Sis\Country\CountryPackLoader;
use Chamilo\CoreBundle\Sis\SisConfig;
use Chamilo\CourseBundle\Entity\CAttendance;
use Chamilo\CourseBundle\Entity\CAttendanceCalendar;
use Chamilo\CourseBundle\Entity\CAttendanceSheet;
use Chamilo\Tests\ChamiloTestTrait;
use DateTime;
use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;
use Symfony\Component\HttpFoundation\Response;

use const JSON_THROW_ON_ERROR;

final class SisReportsControllerTest extends WebTestCase
{
    use ChamiloTestTrait;

    public function testDisabledReportsAreNotFound(): void
    {
        $client = self::createClient();
        $admin = $this->getUser('admin');
        self::assertNotNull($admin);
        $client->loginUser($admin);
        $client->request('GET', '/sis/reports');
        self::assertResponseStatusCodeSame(Response::HTTP_NOT_FOUND);
        $client->request('GET', '/sis-data/reports/headcount');
        self::assertResponseStatusCodeSame(Response::HTTP_NOT_FOUND);
        $client->request('GET', '/sis-data/reports/attendance');
        self::assertResponseStatusCodeSame(Response::HTTP_NOT_FOUND);
    }

    public function testReportAccessMatrixAndComputations(): void
    {
        $client = self::createClient();
        $client->disableReboot();
        $this->enableSis('be');

        $suffix = bin2hex(random_bytes(3));
        $manager = $this->createUser('sis_rep_mgr_'.$suffix, '', '', 'ROLE_SIS_MANAGER');
        $studentUser = $this->createUser('sis_rep_stu_'.$suffix, '', '', 'ROLE_STUDENT');
        $teacher = $this->createUser('sis_rep_tea_'.$suffix, '', '', 'ROLE_TEACHER');
        self::assertNotNull($manager);
        self::assertNotNull($studentUser);
        self::assertNotNull($teacher);

        $client->loginUser($studentUser);
        $client->request('GET', '/sis-data/reports/headcount');
        self::assertResponseStatusCodeSame(Response::HTTP_FORBIDDEN);
        $client->loginUser($teacher);
        $client->request('GET', '/sis/reports');
        self::assertResponseStatusCodeSame(Response::HTTP_FORBIDDEN);

        $client->loginUser($manager);
        $client->request('GET', '/sis/reports');
        self::assertResponseIsSuccessful();
        $client->request('GET', '/sis/reports/headcount');
        self::assertResponseIsSuccessful();

        $enrolled = $this->createSisStudent($client, 'sis_rep_in_'.$suffix, [
            'enrolledAt' => '2025-09-01',
            'pupilStatus' => 'regular',
            'educationLevel' => 'primary',
            'implantation' => 'Centre',
        ]);
        $left = $this->createSisStudent($client, 'sis_rep_left_'.$suffix, [
            'enrolledAt' => '2025-09-01',
            'leftAt' => '2026-01-10',
            'pupilStatus' => 'regular',
        ]);
        $free = $this->createSisStudent($client, 'sis_rep_free_'.$suffix, [
            'enrolledAt' => '2025-09-01',
            'pupilStatus' => 'free',
            'educationLevel' => 'secondary',
        ]);
        $missing = $this->createSisStudent($client, 'sis_rep_miss_'.$suffix, [
            'pupilStatus' => 'regular',
        ]);

        $client->request(
            'POST',
            '/sis-data/classes',
            [],
            [],
            ['CONTENT_TYPE' => 'application/json', 'HTTP_ACCEPT' => 'application/json', 'HTTP_SEC_FETCH_SITE' => 'same-origin'],
            json_encode(['title' => 'P1 '.$suffix], JSON_THROW_ON_ERROR),
        );
        self::assertResponseStatusCodeSame(Response::HTTP_CREATED);
        $class = json_decode((string) $client->getResponse()->getContent(), true, 512, JSON_THROW_ON_ERROR);
        $client->request(
            'POST',
            '/sis-data/classes/'.$class['id'].'/members',
            [],
            [],
            ['CONTENT_TYPE' => 'application/json', 'HTTP_ACCEPT' => 'application/json', 'HTTP_SEC_FETCH_SITE' => 'same-origin'],
            json_encode(['userId' => $enrolled['userId']], JSON_THROW_ON_ERROR),
        );
        self::assertResponseIsSuccessful();

        $this->seedAttendance($enrolled['userId'], $free['userId']);

        $client->request('GET', '/sis-data/reports/headcount?asOf=2026-01-15');
        self::assertResponseIsSuccessful();
        $headcount = json_decode((string) $client->getResponse()->getContent(), true, 512, JSON_THROW_ON_ERROR);
        self::assertSame('2026-01-15', $headcount['asOf']);
        $enrolledIds = array_column($headcount['enrolled'], 'userId');
        self::assertContains($enrolled['userId'], $enrolledIds);
        self::assertContains($free['userId'], $enrolledIds);
        self::assertNotContains($left['userId'], $enrolledIds);
        self::assertNotContains($missing['userId'], $enrolledIds);
        self::assertContains($left['userId'], array_column($headcount['leftBefore'], 'userId'));
        self::assertContains($missing['userId'], array_column($headcount['missingEnrollmentDate'], 'userId'));
        self::assertGreaterThanOrEqual(1, $headcount['regularCount']);
        self::assertGreaterThanOrEqual(1, $headcount['freeCount']);
        self::assertArrayHasKey('P1 '.$suffix, $headcount['byClass']);
        self::assertArrayHasKey('primary', $headcount['byLevel']);
        self::assertArrayHasKey('Centre', $headcount['byImplantation']);

        $never = null;
        foreach ($headcount['enrolled'] as $row) {
            if ($row['userId'] === $free['userId']) {
                $never = $row['neverPresent'];
            }
        }
        self::assertTrue($never);

        $client->request('GET', '/sis-data/reports/headcount.csv?asOf=2026-01-15');
        self::assertResponseIsSuccessful();
        self::assertStringContainsString('text/csv', (string) $client->getResponse()->headers->get('Content-Type'));

        $client->request('GET', '/sis-data/reports/attendance?from=2026-01-01&to=2026-01-31');
        self::assertResponseIsSuccessful();
        $attendance = json_decode((string) $client->getResponse()->getContent(), true, 512, JSON_THROW_ON_ERROR);
        $byUser = [];
        foreach ($attendance['students'] as $row) {
            $byUser[$row['userId']] = $row;
        }
        self::assertSame(1, $byUser[$enrolled['userId']]['present']);
        self::assertSame(1, $byUser[$free['userId']]['absent']);

        $client->request('GET', '/sis-data/reports/attendance.csv?from=2026-01-01&to=2026-01-31');
        self::assertResponseIsSuccessful();
        self::assertStringContainsString('text/csv', (string) $client->getResponse()->headers->get('Content-Type'));
    }

    /**
     * @param array<string, mixed> $extra
     *
     * @return array<string, mixed>
     */
    private function createSisStudent(object $client, string $username, array $extra): array
    {
        $payload = array_merge([
            'kind' => 'student',
            'username' => $username,
            'email' => $username.'@example.com',
            'firstname' => 'Pupil',
            'lastname' => $username,
        ], $extra);
        $client->request(
            'POST',
            '/sis-data/people',
            [],
            [],
            ['CONTENT_TYPE' => 'application/json', 'HTTP_ACCEPT' => 'application/json', 'HTTP_SEC_FETCH_SITE' => 'same-origin'],
            json_encode($payload, JSON_THROW_ON_ERROR),
        );
        self::assertResponseStatusCodeSame(Response::HTTP_CREATED);

        return json_decode((string) $client->getResponse()->getContent(), true, 512, JSON_THROW_ON_ERROR);
    }

    private function seedAttendance(int $presentUserId, int $absentUserId): void
    {
        $em = $this->getEntityManager();
        $teacher = $this->createUser('sis_att_tea_'.bin2hex(random_bytes(2)), '', '', 'ROLE_TEACHER');
        $course = $this->createCourse('SIS attendance '.$presentUserId);
        self::assertNotNull($teacher);
        self::assertNotNull($course);
        $course->setVisibility(Course::REGISTERED);
        $course->addUserAsTeacher($teacher);
        $present = $em->find(User::class, $presentUserId);
        $absent = $em->find(User::class, $absentUserId);
        self::assertInstanceOf(User::class, $present);
        self::assertInstanceOf(User::class, $absent);
        $course->addUserAsStudent($present);
        $course->addUserAsStudent($absent);
        self::getContainer()->get(CourseRepository::class)->update($course);

        $attendance = (new CAttendance())
            ->setTitle('SIS attendance')
            ->setLocked(0)
            ->setParent($course)
            ->setCreator($teacher)
            ->addCourseLink($course)
        ;
        $em->persist($attendance);
        $calendar = (new CAttendanceCalendar())
            ->setAttendance($attendance)
            ->setDateTime(new DateTime('2026-01-12 08:00:00'))
            ->setDoneAttendance(true)
            ->setBlocked(false)
        ;
        $attendance->addCalendar($calendar);
        $em->persist($calendar);
        $em->persist((new CAttendanceSheet())->setUser($present)->setAttendanceCalendar($calendar)->setPresence(CAttendanceSheet::PRESENT));
        $em->persist((new CAttendanceSheet())->setUser($absent)->setAttendanceCalendar($calendar)->setPresence(CAttendanceSheet::ABSENT));
        $em->flush();
    }

    private function enableSis(string $countryPack): void
    {
        $loader = self::getContainer()->get(CountryPackLoader::class);
        self::getContainer()->set(SisConfig::class, new SisConfig(true, $countryPack, $loader));
    }
}
