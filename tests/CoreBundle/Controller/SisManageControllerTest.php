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

final class SisManageControllerTest extends WebTestCase
{
    use ChamiloTestTrait;

    /**
     * @return list<string>
     */
    private function sisPaths(): array
    {
        return ['/sis', '/sis/people', '/sis/salaries', '/sis/costs', '/sis/planning', '/sis/reports', '/sis-data'];
    }

    public function testDisabledSisAnswersNotFoundForEveryone(): void
    {
        $client = self::createClient();
        self::getContainer()->get('chamilo.admin_index_blocks')->clear();
        $admin = $this->getUser('admin');
        self::assertNotNull($admin);
        $client->loginUser($admin);

        foreach ($this->sisPaths() as $path) {
            $client->request('GET', $path);
            self::assertResponseStatusCodeSame(Response::HTTP_NOT_FOUND, $path.' must be invisible while the SIS is disabled');
        }

        $client->restart();
        foreach ($this->sisPaths() as $path) {
            $client->request('GET', $path);
            self::assertResponseStatusCodeSame(Response::HTTP_NOT_FOUND, $path.' must stay invisible to anonymous visitors while disabled');
        }

        $client->loginUser($admin);
        $client->request('GET', '/admin/index', [], [], ['HTTP_ACCEPT' => 'application/json']);
        self::assertResponseIsSuccessful();
        $blocks = json_decode((string) $client->getResponse()->getContent(), true, 512, JSON_THROW_ON_ERROR);
        self::assertArrayNotHasKey('sis', $blocks);

        $client->request('GET', '/platform-config/list');
        self::assertResponseIsSuccessful();
        $config = json_decode((string) $client->getResponse()->getContent(), true, 512, JSON_THROW_ON_ERROR);
        self::assertArrayNotHasKey('sis', $config);
    }

    public function testEnabledSisAllowsAdminAndRefusesOthers(): void
    {
        $client = self::createClient();
        $client->disableReboot();
        $this->enableSis('be');
        self::getContainer()->get('chamilo.admin_index_blocks')->clear();

        $admin = $this->getUser('admin');
        self::assertNotNull($admin);
        $client->loginUser($admin);

        foreach (['/sis', '/sis/people', '/sis/salaries', '/sis/costs', '/sis/planning', '/sis/reports'] as $path) {
            $client->request('GET', $path);
            self::assertResponseIsSuccessful($path.' must be reachable by a platform administrator');
        }

        $client->request('GET', '/sis-data');
        self::assertResponseIsSuccessful();
        $data = json_decode((string) $client->getResponse()->getContent(), true, 512, JSON_THROW_ON_ERROR);
        self::assertSame('be', $data['countryPack']['code']);
        self::assertSame('Belgium (example)', $data['countryPack']['label']);
        self::assertSame('National register number', $data['countryPack']['staff_fields']['national_register_number']);
        self::assertSame('National register number', $data['countryPack']['student_id']['label']);
        self::assertCount(5, $data['sections']);

        $client->request('GET', '/admin/index', [], [], ['HTTP_ACCEPT' => 'application/json']);
        self::assertResponseIsSuccessful();
        $blocks = json_decode((string) $client->getResponse()->getContent(), true, 512, JSON_THROW_ON_ERROR);
        self::assertArrayHasKey('sis', $blocks);
        self::assertContains('item-sis-manage', array_column($blocks['sis']['items'], 'class'));

        $client->request('GET', '/platform-config/list');
        $config = json_decode((string) $client->getResponse()->getContent(), true, 512, JSON_THROW_ON_ERROR);
        self::assertTrue($config['sis']['enabled']);

        $student = $this->createUser('sis_student_'.bin2hex(random_bytes(3)), '', '', 'ROLE_STUDENT');
        self::assertNotNull($student);
        $client->loginUser($student);

        foreach ($this->sisPaths() as $path) {
            $client->request('GET', $path);
            self::assertResponseStatusCodeSame(Response::HTTP_FORBIDDEN, $path.' must refuse a non-admin');
        }

        $manager = $this->createUser('sis_manager_'.bin2hex(random_bytes(3)), '', '', 'ROLE_SIS_MANAGER');
        self::assertNotNull($manager);
        $client->loginUser($manager);
        foreach (['/sis', '/sis/people', '/sis/costs', '/sis/planning', '/sis/reports', '/sis-data'] as $path) {
            $client->request('GET', $path);
            self::assertResponseIsSuccessful($path.' must be reachable by a SIS manager');
        }
        $client->request('GET', '/sis/salaries');
        self::assertResponseStatusCodeSame(Response::HTTP_FORBIDDEN, 'A SIS manager without salaries permission cannot open salaries');

        $client->request('GET', '/platform-config/list');
        $managerConfig = json_decode((string) $client->getResponse()->getContent(), true, 512, JSON_THROW_ON_ERROR);
        self::assertTrue($managerConfig['sis']['enabled'], 'A SIS manager receives the flag that shows the main-menu entry');

        $client->restart();
        foreach ($this->sisPaths() as $path) {
            $client->request('GET', $path);
            self::assertResponseStatusCodeSame(Response::HTTP_FORBIDDEN, $path.' must refuse an anonymous visitor when enabled');
        }

        $client->loginUser($student);
        $client->request('GET', '/platform-config/list');
        $studentConfig = json_decode((string) $client->getResponse()->getContent(), true, 512, JSON_THROW_ON_ERROR);
        self::assertArrayNotHasKey('sis', $studentConfig, 'A student must not receive the SIS menu flag');
    }

    private function enableSis(string $countryPack): void
    {
        $loader = self::getContainer()->get(CountryPackLoader::class);
        self::getContainer()->set(SisConfig::class, new SisConfig(true, $countryPack, $loader));
    }
}
