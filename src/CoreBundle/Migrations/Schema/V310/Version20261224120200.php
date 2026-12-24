<?php

declare(strict_types=1);

/* For licensing terms, see /license.txt */

namespace Chamilo\CoreBundle\Migrations\Schema\V310;

use Chamilo\CoreBundle\Migrations\AbstractMigrationChamilo;
use Doctrine\DBAL\Schema\Schema;

/**
 * Keep the requests left in the queue of the removed AdvancedSubscription plugin.
 */
final class Version20261224120200 extends AbstractMigrationChamilo
{
    public function getDescription(): string
    {
        return 'Import the queue of the removed AdvancedSubscription plugin into the session subscription requests.';
    }

    public function up(Schema $schema): void
    {
        if (!$schema->hasTable('plugin_advanced_subscription_queue')) {
            return;
        }

        // Old statuses: 0 started, 1 rejected by the boss, 2 approved by the boss, 3 rejected by the
        // administrator, 10 approved. A request belongs to the access URL of its session.
        $this->addSql(
            'INSERT INTO session_subscription_request (user_id, session_id, access_url_id, status, requested_at)
             SELECT q.user_id, q.session_id, MIN(au.access_url_id),
                    CASE q.status WHEN 0 THEN 1 WHEN 1 THEN 3 WHEN 2 THEN 2 WHEN 3 THEN 4 ELSE 5 END,
                    q.created_at
             FROM plugin_advanced_subscription_queue q
             INNER JOIN user u ON u.id = q.user_id
             INNER JOIN session s ON s.id = q.session_id
             INNER JOIN access_url_rel_session au ON au.session_id = s.id
             WHERE q.status IN (0, 1, 2, 3, 10)
               AND NOT EXISTS (
                   SELECT 1 FROM session_subscription_request r
                   WHERE r.user_id = q.user_id AND r.session_id = q.session_id
               )
             GROUP BY q.id, q.user_id, q.session_id, q.status, q.created_at'
        );
    }

    public function down(Schema $schema): void {}
}
