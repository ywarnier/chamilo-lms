<?php

/* For licensing terms, see /license.txt */

declare(strict_types=1);

namespace Chamilo\Tests\CoreBundle\Command;

use ArrayObject;
use Chamilo\CoreBundle\Command\SlackSendRemindersCommand;
use Chamilo\CoreBundle\Entity\AccessUrlRelPlugin;
use Chamilo\CoreBundle\Entity\Course;
use Chamilo\CoreBundle\Entity\Plugin;
use Chamilo\CoreBundle\Framework\Container;
use Chamilo\CoreBundle\Helpers\AccessUrlHelper;
use Chamilo\CoreBundle\Repository\Node\CourseRepository;
use Chamilo\CourseBundle\Entity\CStudentPublication;
use Chamilo\CourseBundle\Entity\CStudentPublicationAssignment;
use Chamilo\Tests\AbstractApiTest;
use Chamilo\Tests\ChamiloTestTrait;
use Database;
use DateTime;
use DateTimeZone;
use Doctrine\DBAL\Connection;
use Psr\Log\NullLogger;
use SlackPlugin;
use Symfony\Component\Console\Tester\CommandTester;
use Symfony\Component\HttpClient\MockHttpClient;
use Symfony\Component\HttpClient\Response\MockResponse;

use const PHP_URL_PATH;
use const PHP_URL_QUERY;

final class SlackSendRemindersCommandTest extends AbstractApiTest
{
    use ChamiloTestTrait;

    public function testDeadlineAndUnfinishedCourseRemindersAreSentOnceInTheirWindow(): void
    {
        $this->enablePlugin();
        $em = $this->getEntityManager();
        $connection = self::getContainer()->get(Connection::class);

        // Due in 2 days and 1 hour: inside the 2-day window. Due in 5 days: outside it.
        $course = $this->createCourse('Slack reminder course');
        $this->createAssignment($course, 'Due soon', '+2 days +1 hour');
        $this->createAssignment($course, 'Due later', '+5 days');

        // A learner of a course with learning paths, subscribed 7.5 days ago and never back: one reminder.
        $lpCourseId = (int) $connection->fetchOne(
            'SELECT rl.c_id FROM c_lp lp INNER JOIN resource_link rl ON rl.resource_node_id = lp.resource_node_id
            WHERE rl.session_id IS NULL AND rl.visibility = 2 AND rl.deleted_at IS NULL LIMIT 1'
        );
        self::assertGreaterThan(0, $lpCourseId, 'The fixtures provide a course with learning paths.');
        $lpCourse = $em->find(Course::class, $lpCourseId);
        $learner = $this->createUser('slack_reminder_learner');
        $lpCourse->addUserAsStudent($learner);
        self::getContainer()->get(CourseRepository::class)->update($lpCourse);
        $connection->executeStatement(
            'UPDATE course_rel_user SET subscription_date = :date WHERE user_id = :user AND c_id = :course',
            [
                'date' => (new DateTime('-7 days -12 hours', new DateTimeZone('UTC')))->format('Y-m-d H:i:s'),
                'user' => $learner->getId(),
                'course' => $lpCourseId,
            ]
        );

        /** @var ArrayObject<int, array{path: string, query: string, body: mixed}> $requests */
        $requests = new ArrayObject();
        $http = new MockHttpClient(static function (string $method, string $url, array $options) use ($requests): MockResponse {
            $body = (string) ($options['body'] ?? '');
            $requests->append(['path' => (string) parse_url($url, PHP_URL_PATH), 'query' => (string) parse_url($url, PHP_URL_QUERY), 'body' => '' !== $body ? json_decode($body, true) : null]);

            return match (true) {
                str_contains($url, 'users.lookupByEmail') => new MockResponse('{"ok":true,"user":{"id":"U9"}}'),
                str_contains($url, 'conversations.open') => new MockResponse('{"ok":true,"channel":{"id":"D9"}}'),
                default => new MockResponse('{"ok":true}'),
            };
        });

        $command = new SlackSendRemindersCommand(
            $connection,
            $em,
            self::getContainer()->get(AccessUrlHelper::class),
            $http,
            new NullLogger(),
        );
        $tester = new CommandTester($command);

        $tester->execute(['--dry-run' => true]);
        self::assertCount(0, $requests, 'A dry run sends nothing.');
        self::assertStringContainsString('Deadline reminders: 1. Unfinished course reminders: 1.', $tester->getDisplay());

        $tester->execute([]);
        self::assertSame(0, $tester->getStatusCode());
        $all = $requests->getArrayCopy();

        $channelPosts = array_values(array_filter($all, static fn (array $r): bool => 'C0TEST' === ($r['body']['channel'] ?? null)));
        self::assertCount(1, $channelPosts);
        self::assertSame('Assignment due soon in Slack reminder course: Due soon', $channelPosts[0]['body']['text']);

        $dm = array_values(array_filter($all, static fn (array $r): bool => 'D9' === ($r['body']['channel'] ?? null)));
        self::assertCount(1, $dm);
        self::assertStringContainsString('You have not finished', $dm[0]['body']['text']);
        self::assertStringContainsString('email=slack_reminder_learner@example.com', implode(' ', array_column($all, 'query')));
    }

    private function createAssignment(Course $course, string $title, string $dueIn): void
    {
        $em = $this->getEntityManager();
        $publication = (new CStudentPublication())
            ->setTitle($title)
            ->setParent($course)
            ->setFiletype('folder')
            ->setWeight(0)
            ->setActive(1)
            ->setCreator($this->getAdmin())
            ->addCourseLink($course)
        ;
        $em->persist($publication);
        $assignment = (new CStudentPublicationAssignment())
            ->setPublication($publication)
            ->setExpiresOn(new DateTime($dueIn, new DateTimeZone('UTC')))
        ;
        $em->persist($assignment);
        $em->flush();
    }

    private function enablePlugin(): void
    {
        $em = $this->getEntityManager();
        Container::setContainer(self::getContainer());
        Database::setManager($em);

        $plugin = $em->getRepository(Plugin::class)->findOneBy(['title' => 'Slack']) ?? (new Plugin())->setTitle('Slack')->setSource(Plugin::SOURCE_OFFICIAL);
        $plugin->setInstalled(true)->setInstalledVersion('1.0');
        $rel = (new AccessUrlRelPlugin())->setUrl($this->getAccessUrl())->setActive(true)->setConfiguration([
            'bot_token' => 'xoxb-test',
            'channel' => 'C0TEST',
            'remind_deadlines' => 'true',
            'deadline_days' => '2',
            'remind_unfinished_courses' => 'true',
            'inactivity_days' => '7',
        ]);
        $plugin->addConfigurationsInUrl($rel);
        $em->persist($plugin);
        $em->persist($rel);
        $em->flush();

        SlackPlugin::create()->get_settings(true);
    }
}
