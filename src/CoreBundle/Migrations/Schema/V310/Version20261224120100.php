<?php

declare(strict_types=1);

/* For licensing terms, see /license.txt */

namespace Chamilo\CoreBundle\Migrations\Schema\V310;

use Chamilo\CoreBundle\DataFixtures\SettingsCurrentFixtures;
use Chamilo\CoreBundle\Migrations\AbstractMigrationChamilo;
use Doctrine\DBAL\Schema\Schema;
use RuntimeException;

/**
 * Register the session subscription request settings on existing installations, disabled.
 * Preserve any configured value and do not re-sync unrelated settings.
 */
final class Version20261224120100 extends AbstractMigrationChamilo
{
    private const string CATEGORY = 'workflows';

    /**
     * Variable => default value.
     */
    private const array VARIABLES = [
        'session_subscription_requests_enabled' => 'false',
        'session_subscription_request_without_boss' => 'skip',
        'session_subscription_request_max_sessions' => '0',
        'session_subscription_request_max_hours' => '0',
        'session_subscription_request_max_cost' => '0',
        'session_subscription_request_year_start' => '01-01',
        'session_subscription_request_require_induction' => 'false',
        'session_subscription_request_link_days' => '14',
        'session_subscription_request_terms' => '',
    ];

    public function getDescription(): string
    {
        return 'Register the session subscription request settings, disabled by default.';
    }

    public function up(Schema $schema): void
    {
        if (!$schema->hasTable('settings')) {
            throw new RuntimeException('The settings table does not exist.');
        }

        $metadataByName = [];
        foreach (SettingsCurrentFixtures::getNewConfigurationSettings()[self::CATEGORY] ?? [] as $candidate) {
            $metadataByName[$candidate['name'] ?? ''] = $candidate;
        }

        foreach (self::VARIABLES as $variable => $default) {
            $metadata = $metadataByName[$variable] ?? null;
            if (null === $metadata) {
                throw new RuntimeException(\sprintf('Metadata of the setting %s is missing.', $variable));
            }

            $existing = (int) $this->connection->fetchOne(
                'SELECT COUNT(*) FROM settings WHERE variable = ? AND access_url = 1 AND subkey IS NULL',
                [$variable],
            );
            if ($existing > 1) {
                throw new RuntimeException(\sprintf('Duplicate global settings %s found.', $variable));
            }

            if (1 === $existing) {
                $this->addSql(
                    'UPDATE settings SET category = ?, title = ?, comment = ? WHERE variable = ? AND access_url = 1 AND subkey IS NULL',
                    [self::CATEGORY, (string) $metadata['title'], (string) $metadata['comment'], $variable],
                );

                continue;
            }

            $this->addSql(
                'INSERT INTO settings (variable, category, title, comment, selected_value, access_url, access_url_changeable, access_url_locked)'
                .' VALUES (?, ?, ?, ?, ?, 1, 0, 0)',
                [$variable, self::CATEGORY, (string) $metadata['title'], (string) $metadata['comment'], $default],
            );
        }
    }

    public function down(Schema $schema): void
    {
        // Keep the administrator's choice on rollback.
    }
}
