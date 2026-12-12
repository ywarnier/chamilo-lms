<?php

/* For licensing terms, see /license.txt */

declare(strict_types=1);

namespace Chamilo\CoreBundle\Command;

use Chamilo\CoreBundle\Entity\Course;
use Chamilo\CoreBundle\Entity\CourseRelUser;
use Chamilo\CoreBundle\Entity\ResourceLink;
use Chamilo\CoreBundle\Entity\Session;
use Chamilo\CoreBundle\Entity\User;
use Chamilo\CoreBundle\Helpers\AccessUrlHelper;
use Chamilo\PluginBundle\Slack\SlackLinks;
use Chamilo\PluginBundle\Slack\SlackMessageBuilder;
use DateTimeImmutable;
use DateTimeZone;
use Doctrine\DBAL\ArrayParameterType;
use Doctrine\DBAL\Connection;
use Doctrine\ORM\EntityManagerInterface;
use Psr\Log\LoggerInterface;
use SlackPlugin;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Input\InputOption;
use Symfony\Component\Console\Output\OutputInterface;
use Symfony\Contracts\HttpClient\HttpClientInterface;

use const FILTER_VALIDATE_INT;

/**
 * Slack plugin reminders, meant to run once a day from cron.
 *
 * Each reminder covers a one-day window (deadlines N days ahead, last course access N days ago), so a
 * daily run sends each reminder once without keeping any state.
 */
#[AsCommand(
    name: 'slack:send-reminders',
    description: 'Send the Slack plugin reminders: assignment deadlines and unfinished courses.',
)]
class SlackSendRemindersCommand extends Command
{
    // Stay under the users.lookupByEmail Tier 3 limit (50+ calls per minute).
    private const DIRECT_MESSAGE_DELAY_MICROSECONDS = 1_250_000;

    public function __construct(
        private readonly Connection $connection,
        private readonly EntityManagerInterface $entityManager,
        private readonly AccessUrlHelper $accessUrlHelper,
        private readonly HttpClientInterface $httpClient,
        private readonly LoggerInterface $logger,
    ) {
        parent::__construct();
    }

    protected function configure(): void
    {
        $this
            ->addOption('dry-run', null, InputOption::VALUE_NONE, 'List the reminders without sending them.')
            ->addOption('limit', null, InputOption::VALUE_REQUIRED, 'Maximum number of direct messages in this run.', '200')
        ;
    }

    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        $plugin = SlackPlugin::create();
        if (!$plugin->isEnabled()) {
            $output->writeln('<comment>The Slack plugin is not enabled on this access URL.</comment>');

            return Command::SUCCESS;
        }

        $limit = filter_var($input->getOption('limit'), FILTER_VALIDATE_INT);
        if (false === $limit || $limit < 0) {
            $output->writeln('<error>--limit must be a positive integer.</error>');

            return Command::INVALID;
        }

        $dryRun = (bool) $input->getOption('dry-run');
        $now = new DateTimeImmutable('now', new DateTimeZone('UTC'));
        $urlId = (int) $this->accessUrlHelper->getCurrent()?->getId();

        $deadlines = 0;
        if ($plugin->isTrue(SlackPlugin::SETTING_REMIND_DEADLINES) && $plugin->canPostToChannel()) {
            $deadlines = $this->sendDeadlineReminders($plugin, $now, $urlId, $dryRun, $output);
        }

        $unfinished = 0;
        if ($plugin->isTrue(SlackPlugin::SETTING_REMIND_UNFINISHED_COURSES) && $plugin->canSendDirectMessages()) {
            $unfinished = $this->sendUnfinishedCourseReminders($plugin, $now, $urlId, $limit, $dryRun, $output);
        }

        $output->writeln(\sprintf(
            '<info>Slack reminders %s. Deadline reminders: %d. Unfinished course reminders: %d.</info>',
            $dryRun ? 'dry run completed' : 'sent',
            $deadlines,
            $unfinished
        ));

        return Command::SUCCESS;
    }

    private function sendDeadlineReminders(SlackPlugin $plugin, DateTimeImmutable $now, int $urlId, bool $dryRun, OutputInterface $output): int
    {
        $days = $plugin->getDays(SlackPlugin::SETTING_DEADLINE_DAYS, SlackPlugin::DEFAULT_DEADLINE_DAYS);
        $from = $now->modify('+'.$days.' days');

        // Same audience as the live notification: the whole course, not a group, a class,
        // one learner, or a closed/hidden course.
        $rows = $this->connection->fetchAllAssociative(
            'SELECT p.iid, p.title, rl.c_id, rl.session_id, COALESCE(a.expires_on, a.ends_on) AS deadline
            FROM c_student_publication p
            INNER JOIN c_student_publication_assignment a ON a.publication_id = p.iid
            INNER JOIN resource_link rl ON rl.resource_node_id = p.resource_node_id
            INNER JOIN course c ON c.id = rl.c_id
            INNER JOIN access_url_rel_course au ON au.c_id = c.id AND au.access_url_id = :url
            WHERE p.filetype = :folder
                AND p.parent_id IS NULL
                AND p.group_category_work_id = 0
                AND rl.visibility = :published
                AND rl.deleted_at IS NULL
                AND rl.group_id IS NULL
                AND rl.user_id IS NULL
                AND rl.usergroup_id IS NULL
                AND c.deleted_at IS NULL
                AND c.visibility IN (:visibilities)
                AND NOT EXISTS (
                    SELECT 1 FROM c_student_publication_rel_user ru WHERE ru.work_id = p.iid
                )
                AND COALESCE(a.expires_on, a.ends_on) >= :from
                AND COALESCE(a.expires_on, a.ends_on) < :to
            ORDER BY deadline',
            [
                'url' => $urlId,
                'folder' => 'folder',
                'published' => ResourceLink::VISIBILITY_PUBLISHED,
                'visibilities' => [Course::REGISTERED, Course::OPEN_PLATFORM, Course::OPEN_WORLD],
                'from' => $from->format('Y-m-d H:i:s'),
                'to' => $from->modify('+1 day')->format('Y-m-d H:i:s'),
            ],
            [
                'visibilities' => ArrayParameterType::INTEGER,
            ]
        );

        $client = $plugin->createClient($this->httpClient, $this->logger);
        $sent = 0;
        foreach ($rows as $row) {
            $course = $this->entityManager->find(Course::class, (int) $row['c_id']);
            if (!$course instanceof Course) {
                continue;
            }
            $session = null !== $row['session_id'] ? $this->entityManager->find(Session::class, (int) $row['session_id']) : null;

            $output->writeln(\sprintf('Deadline: assignment #%d in course #%d', (int) $row['iid'], (int) $course->getId()), OutputInterface::VERBOSITY_VERBOSE);
            if ($dryRun) {
                $sent++;

                continue;
            }

            $message = SlackMessageBuilder::build(
                \sprintf($plugin->get_lang('DeadlineReminder'), $this->courseLabel($course, $session)),
                (string) $row['title'],
                SlackLinks::assignment((int) $row['iid'], $course, $session),
                $plugin->get_lang('Open'),
                '',
                \sprintf($plugin->get_lang('DueOn'), $plugin->formatDate((string) $row['deadline'])),
            );
            if ($client->postToChannel($message)) {
                $sent++;
            }
        }

        return $sent;
    }

    private function sendUnfinishedCourseReminders(SlackPlugin $plugin, DateTimeImmutable $now, int $urlId, int $limit, bool $dryRun, OutputInterface $output): int
    {
        $days = $plugin->getDays(SlackPlugin::SETTING_INACTIVITY_DAYS, SlackPlugin::DEFAULT_INACTIVITY_DAYS);
        $to = $now->modify('-'.$days.' days');

        // Progress is the average over the course's published learning paths (a missing view counts as 0).
        // Last activity is the last course access, or the subscription date for learners who never came.
        $rows = $this->connection->fetchAllAssociative(
            'SELECT cru.user_id, cru.c_id, AVG(COALESCE(v.progress, 0)) AS progress
            FROM course_rel_user cru
            INNER JOIN user u ON u.id = cru.user_id AND u.active = 1
            INNER JOIN course c ON c.id = cru.c_id AND c.deleted_at IS NULL AND c.visibility IN (:visibilities)
            INNER JOIN access_url_rel_course au ON au.c_id = c.id AND au.access_url_id = :url
            INNER JOIN resource_link rl ON rl.c_id = cru.c_id
                AND rl.session_id IS NULL
                AND rl.group_id IS NULL
                AND rl.user_id IS NULL
                AND rl.usergroup_id IS NULL
                AND rl.visibility = :published
                AND rl.deleted_at IS NULL
            INNER JOIN c_lp lp ON lp.resource_node_id = rl.resource_node_id
            LEFT JOIN c_lp_view v ON v.lp_id = lp.iid
                AND v.user_id = cru.user_id
                AND v.c_id = cru.c_id
                AND v.session_id IS NULL
            WHERE cru.status = :student
                AND cru.relation_type = 0
                AND COALESCE(
                    (SELECT MAX(t.login_course_date) FROM track_e_course_access t WHERE t.user_id = cru.user_id AND t.c_id = cru.c_id),
                    cru.subscription_date
                ) >= :from
                AND COALESCE(
                    (SELECT MAX(t.login_course_date) FROM track_e_course_access t WHERE t.user_id = cru.user_id AND t.c_id = cru.c_id),
                    cru.subscription_date
                ) < :to
            GROUP BY cru.user_id, cru.c_id
            HAVING AVG(COALESCE(v.progress, 0)) < 100
            ORDER BY cru.c_id, cru.user_id',
            [
                'url' => $urlId,
                'published' => ResourceLink::VISIBILITY_PUBLISHED,
                'visibilities' => [Course::REGISTERED, Course::OPEN_PLATFORM, Course::OPEN_WORLD],
                'student' => CourseRelUser::STUDENT,
                'from' => $to->modify('-1 day')->format('Y-m-d H:i:s'),
                'to' => $to->format('Y-m-d H:i:s'),
            ],
            [
                'visibilities' => ArrayParameterType::INTEGER,
            ]
        );

        $client = $plugin->createClient($this->httpClient, $this->logger);
        $sent = 0;
        foreach ($rows as $row) {
            if ($sent >= $limit) {
                $output->writeln(\sprintf('<comment>Stopped at the limit of %d direct messages.</comment>', $limit));

                break;
            }

            $user = $this->entityManager->find(User::class, (int) $row['user_id']);
            $course = $this->entityManager->find(Course::class, (int) $row['c_id']);
            if (!$user instanceof User || !$course instanceof Course) {
                continue;
            }

            $output->writeln(\sprintf('Unfinished: user #%d in course #%d', (int) $user->getId(), (int) $course->getId()), OutputInterface::VERBOSITY_VERBOSE);
            if ($dryRun) {
                $sent++;

                continue;
            }

            $message = SlackMessageBuilder::build(
                \sprintf($plugin->get_lang('UnfinishedCourseReminder'), $course->getTitle()),
                $course->getTitle(),
                SlackLinks::course($course),
                $plugin->get_lang('OpenCourse'),
                \sprintf($plugin->get_lang('UnfinishedCourseDetails'), (string) (int) round((float) $row['progress'])),
            );
            if ($client->postToUserByEmail($user->getEmail(), $message)) {
                $sent++;
            }
            usleep(self::DIRECT_MESSAGE_DELAY_MICROSECONDS);
        }

        return $sent;
    }

    private function courseLabel(Course $course, ?Session $session): string
    {
        return null === $session ? $course->getTitle() : $course->getTitle().' ('.$session->getTitle().')';
    }
}
