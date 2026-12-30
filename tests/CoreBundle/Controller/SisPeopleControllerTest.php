<?php

declare(strict_types=1);

/* For licensing terms, see /license.txt */

namespace Chamilo\Tests\CoreBundle\Controller;

use Chamilo\CoreBundle\Sis\Country\CountryPackLoader;
use Chamilo\CoreBundle\Sis\SisConfig;
use Chamilo\Tests\ChamiloTestTrait;
use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;
use Symfony\Component\HttpFoundation\Response;

use const JSON_THROW_ON_ERROR;

final class SisPeopleControllerTest extends WebTestCase
{
    use ChamiloTestTrait;

    public function testDisabledPeopleApiIsNotFound(): void
    {
        $client = self::createClient();
        $admin = $this->getUser('admin');
        self::assertNotNull($admin);
        $client->loginUser($admin);
        $client->request('GET', '/sis-data/people');
        self::assertResponseStatusCodeSame(Response::HTTP_NOT_FOUND);
    }

    public function testAccessMatrixAndStudentCrud(): void
    {
        $client = self::createClient();
        $client->disableReboot();
        $this->enableSis('be');

        $suffix = bin2hex(random_bytes(3));
        $manager = $this->createUser('sis_mgr_'.$suffix, '', '', 'ROLE_SIS_MANAGER');
        $student = $this->createUser('sis_stu_'.$suffix, '', '', 'ROLE_STUDENT');
        $teacher = $this->createUser('sis_tea_'.$suffix, '', '', 'ROLE_TEACHER');
        self::assertNotNull($manager);
        self::assertNotNull($student);
        self::assertNotNull($teacher);

        $client->loginUser($student);
        $client->request('GET', '/sis-data/people');
        self::assertResponseStatusCodeSame(Response::HTTP_FORBIDDEN);

        $client->loginUser($teacher);
        $client->request('GET', '/sis-data/people');
        self::assertResponseStatusCodeSame(Response::HTTP_FORBIDDEN);

        $client->restart();
        $client->request('GET', '/sis-data/people');
        self::assertResponseStatusCodeSame(Response::HTTP_FORBIDDEN);

        $client->loginUser($manager);
        $client->request('GET', '/sis/people');
        self::assertResponseIsSuccessful();

        $username = 'sis_new_'.$suffix;
        $client->request(
            'POST',
            '/sis-data/people',
            [],
            [],
            ['CONTENT_TYPE' => 'application/json', 'HTTP_ACCEPT' => 'application/json', 'HTTP_SEC_FETCH_SITE' => 'same-origin'],
            json_encode([
                'kind' => 'student',
                'username' => $username,
                'email' => $username.'@example.com',
                'firstname' => 'Ada',
                'lastname' => 'Lovelace',
                'studentNumber' => 'S-'.$suffix,
                'nationalRegisterNumber' => '42012205181',
                'cfwbId' => 'CFWB-'.$suffix,
            ], JSON_THROW_ON_ERROR),
        );
        self::assertResponseStatusCodeSame(Response::HTTP_CREATED);
        $created = json_decode((string) $client->getResponse()->getContent(), true, 512, JSON_THROW_ON_ERROR);
        self::assertSame('S-'.$suffix, $created['studentNumber']);
        $id = (int) $created['id'];

        $client->request('GET', '/sis-data/people?kind=student&q='.$suffix);
        $list = json_decode((string) $client->getResponse()->getContent(), true, 512, JSON_THROW_ON_ERROR);
        self::assertNotEmpty($list['items']);

        $client->request(
            'PUT',
            '/sis-data/people/'.$id,
            [],
            [],
            ['CONTENT_TYPE' => 'application/json', 'HTTP_ACCEPT' => 'application/json', 'HTTP_SEC_FETCH_SITE' => 'same-origin'],
            json_encode(['kind' => 'student', 'studentNumber' => 'S2-'.$suffix], JSON_THROW_ON_ERROR),
        );
        self::assertResponseIsSuccessful();
        $updated = json_decode((string) $client->getResponse()->getContent(), true, 512, JSON_THROW_ON_ERROR);
        self::assertSame('S2-'.$suffix, $updated['studentNumber']);

        $client->request(
            'POST',
            '/sis-data/people',
            [],
            [],
            ['CONTENT_TYPE' => 'application/json', 'HTTP_ACCEPT' => 'application/json', 'HTTP_SEC_FETCH_SITE' => 'same-origin'],
            json_encode([
                'kind' => 'student',
                'username' => 'sis_bad_'.$suffix,
                'email' => 'sis_bad_'.$suffix.'@example.com',
                'firstname' => 'Bad',
                'lastname' => 'Number',
                'nationalRegisterNumber' => '42012205100',
            ], JSON_THROW_ON_ERROR),
        );
        self::assertResponseStatusCodeSame(Response::HTTP_BAD_REQUEST);

        $client->request('DELETE', '/sis-data/people/'.$id, [], [], ['HTTP_SEC_FETCH_SITE' => 'same-origin']);
        self::assertResponseIsSuccessful();
    }

    public function testAdminCanManageClassesAndGuardians(): void
    {
        $client = self::createClient();
        $client->disableReboot();
        $this->enableSis('default');
        $admin = $this->getUser('admin');
        self::assertNotNull($admin);
        $client->loginUser($admin);

        $suffix = bin2hex(random_bytes(3));
        $client->request(
            'POST',
            '/sis-data/people',
            [],
            [],
            ['CONTENT_TYPE' => 'application/json', 'HTTP_ACCEPT' => 'application/json', 'HTTP_SEC_FETCH_SITE' => 'same-origin'],
            json_encode([
                'kind' => 'student',
                'username' => 'sis_cl_stu_'.$suffix,
                'email' => 'sis_cl_stu_'.$suffix.'@example.com',
                'firstname' => 'Student',
                'lastname' => 'One',
            ], JSON_THROW_ON_ERROR),
        );
        self::assertResponseStatusCodeSame(Response::HTTP_CREATED);
        $student = json_decode((string) $client->getResponse()->getContent(), true, 512, JSON_THROW_ON_ERROR);

        $client->request(
            'POST',
            '/sis-data/people',
            [],
            [],
            ['CONTENT_TYPE' => 'application/json', 'HTTP_ACCEPT' => 'application/json', 'HTTP_SEC_FETCH_SITE' => 'same-origin'],
            json_encode([
                'kind' => 'guardian',
                'username' => 'sis_cl_gua_'.$suffix,
                'email' => 'sis_cl_gua_'.$suffix.'@example.com',
                'firstname' => 'Parent',
                'lastname' => 'One',
            ], JSON_THROW_ON_ERROR),
        );
        self::assertResponseStatusCodeSame(Response::HTTP_CREATED);
        $guardian = json_decode((string) $client->getResponse()->getContent(), true, 512, JSON_THROW_ON_ERROR);

        $client->request(
            'POST',
            '/sis-data/guardians',
            [],
            [],
            ['CONTENT_TYPE' => 'application/json', 'HTTP_ACCEPT' => 'application/json', 'HTTP_SEC_FETCH_SITE' => 'same-origin'],
            json_encode([
                'guardianUserId' => $guardian['userId'],
                'studentUserId' => $student['userId'],
                'relationshipType' => 'parent',
                'payer' => true,
                'payerShare' => 100,
            ], JSON_THROW_ON_ERROR),
        );
        self::assertResponseStatusCodeSame(Response::HTTP_CREATED);

        $client->request(
            'POST',
            '/sis-data/classes',
            [],
            [],
            ['CONTENT_TYPE' => 'application/json', 'HTTP_ACCEPT' => 'application/json', 'HTTP_SEC_FETCH_SITE' => 'same-origin'],
            json_encode(['title' => 'Class '.$suffix, 'description' => 'FWB class'], JSON_THROW_ON_ERROR),
        );
        self::assertResponseStatusCodeSame(Response::HTTP_CREATED);
        $class = json_decode((string) $client->getResponse()->getContent(), true, 512, JSON_THROW_ON_ERROR);

        $client->request(
            'POST',
            '/sis-data/classes/'.$class['id'].'/members',
            [],
            [],
            ['CONTENT_TYPE' => 'application/json', 'HTTP_ACCEPT' => 'application/json', 'HTTP_SEC_FETCH_SITE' => 'same-origin'],
            json_encode(['userId' => $student['userId']], JSON_THROW_ON_ERROR),
        );
        self::assertResponseIsSuccessful();
        $detail = json_decode((string) $client->getResponse()->getContent(), true, 512, JSON_THROW_ON_ERROR);
        self::assertNotEmpty($detail['members']);
    }

    public function testPickerAttachExistingUserOrganisationAndGuardianCreate(): void
    {
        $client = self::createClient();
        $client->disableReboot();
        $this->enableSis('default');

        $suffix = bin2hex(random_bytes(3));
        $manager = $this->createUser('sis_pick_mgr_'.$suffix, '', '', 'ROLE_SIS_MANAGER');
        $existing = $this->createUser('sis_pick_exist_'.$suffix, '', '', 'ROLE_STUDENT');
        $student = $this->createUser('sis_pick_stu_'.$suffix, '', '', 'ROLE_STUDENT');
        self::assertNotNull($manager);
        self::assertNotNull($existing);
        self::assertNotNull($student);

        $client->loginUser($student);
        $client->request('GET', '/sis-data/users?q=sis_pick&kind=student');
        self::assertResponseStatusCodeSame(Response::HTTP_FORBIDDEN);

        $client->loginUser($manager);
        $client->request('GET', '/sis-data/users?q=sis_pick_exist_'.$suffix.'&kind=student');
        self::assertResponseIsSuccessful();
        $picker = json_decode((string) $client->getResponse()->getContent(), true, 512, JSON_THROW_ON_ERROR);
        self::assertNotEmpty($picker['items']);
        self::assertSame($existing->getId(), $picker['items'][0]['id']);

        $client->request(
            'POST',
            '/sis-data/organisations',
            [],
            [],
            ['CONTENT_TYPE' => 'application/json', 'HTTP_ACCEPT' => 'application/json', 'HTTP_SEC_FETCH_SITE' => 'same-origin'],
            json_encode(['name' => 'Acme '.$suffix, 'code' => 'ACME'], JSON_THROW_ON_ERROR),
        );
        self::assertResponseStatusCodeSame(Response::HTTP_CREATED);
        $organisation = json_decode((string) $client->getResponse()->getContent(), true, 512, JSON_THROW_ON_ERROR);

        $client->request(
            'POST',
            '/sis-data/people',
            [],
            [],
            ['CONTENT_TYPE' => 'application/json', 'HTTP_ACCEPT' => 'application/json', 'HTTP_SEC_FETCH_SITE' => 'same-origin'],
            json_encode([
                'kind' => 'student',
                'userId' => $existing->getId(),
                'studentNumber' => 'PICK-'.$suffix,
                'organisationId' => $organisation['id'],
                'enrolledAt' => '2025-09-01',
            ], JSON_THROW_ON_ERROR),
        );
        self::assertResponseStatusCodeSame(Response::HTTP_CREATED);
        $attached = json_decode((string) $client->getResponse()->getContent(), true, 512, JSON_THROW_ON_ERROR);
        self::assertSame($existing->getId(), $attached['userId']);
        self::assertSame('Acme '.$suffix, $attached['organisationName']);

        $client->request('GET', '/sis-data/users?q=sis_pick_exist_'.$suffix.'&kind=student');
        $pickerAfter = json_decode((string) $client->getResponse()->getContent(), true, 512, JSON_THROW_ON_ERROR);
        self::assertSame([], $pickerAfter['items']);

        $client->request(
            'POST',
            '/sis-data/people',
            [],
            [],
            ['CONTENT_TYPE' => 'application/json', 'HTTP_ACCEPT' => 'application/json', 'HTTP_SEC_FETCH_SITE' => 'same-origin'],
            json_encode(['kind' => 'student', 'userId' => $existing->getId()], JSON_THROW_ON_ERROR),
        );
        self::assertResponseStatusCodeSame(Response::HTTP_BAD_REQUEST);

        $client->request(
            'POST',
            '/sis-data/people',
            [],
            [],
            ['CONTENT_TYPE' => 'application/json', 'HTTP_ACCEPT' => 'application/json', 'HTTP_SEC_FETCH_SITE' => 'same-origin'],
            json_encode([
                'kind' => 'student',
                'userId' => $student->getId(),
            ], JSON_THROW_ON_ERROR),
        );
        self::assertResponseStatusCodeSame(Response::HTTP_CREATED);
        $sisStudent = json_decode((string) $client->getResponse()->getContent(), true, 512, JSON_THROW_ON_ERROR);

        $client->request(
            'POST',
            '/sis-data/guardians',
            [],
            [],
            ['CONTENT_TYPE' => 'application/json', 'HTTP_ACCEPT' => 'application/json', 'HTTP_SEC_FETCH_SITE' => 'same-origin'],
            json_encode([
                'studentUserId' => $sisStudent['userId'],
                'guardianUsername' => 'sis_pick_gua_'.$suffix,
                'guardianEmail' => 'sis_pick_gua_'.$suffix.'@example.com',
                'guardianFirstname' => 'New',
                'guardianLastname' => 'Guardian',
                'relationshipType' => 'parent',
            ], JSON_THROW_ON_ERROR),
        );
        self::assertResponseStatusCodeSame(Response::HTTP_CREATED);
    }

    private function enableSis(string $countryPack): void
    {
        $loader = self::getContainer()->get(CountryPackLoader::class);
        self::getContainer()->set(SisConfig::class, new SisConfig(true, $countryPack, $loader));
    }
}
