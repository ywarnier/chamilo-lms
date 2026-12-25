<?php

declare(strict_types=1);

/* For licensing terms, see /license.txt */

namespace Chamilo\CoreBundle\Migrations\Schema\V310;

use Chamilo\CoreBundle\Migrations\AbstractMigrationChamilo;
use Doctrine\DBAL\Schema\Schema;

final class Version20261224120000 extends AbstractMigrationChamilo
{
    private const array COLUMNS = [
        'subscription_request_mode' => 'SMALLINT DEFAULT 0 NOT NULL',
        'seats' => 'INT DEFAULT NULL',
        'teaching_hours' => 'INT DEFAULT NULL',
        'cost' => 'NUMERIC(10, 2) DEFAULT NULL',
        'subscription_terms' => 'LONGTEXT DEFAULT NULL',
        'induction_session_id' => 'INT DEFAULT NULL',
    ];

    public function getDescription(): string
    {
        return 'Add the session subscription requests: session columns and the request table.';
    }

    public function up(Schema $schema): void
    {
        // V200\Version20201212114906 (from 1.11) or V310\Version20261124095000 adds the columns first.
        $session = $schema->getTable('session');
        foreach (self::COLUMNS as $column => $definition) {
            if (!$session->hasColumn($column)) {
                $this->addSql('ALTER TABLE session ADD '.$column.' '.$definition);
            }
        }

        if (!$session->hasIndex('IDX_D044D5D464D4DC82')) {
            $this->addSql('CREATE INDEX IDX_D044D5D464D4DC82 ON session (induction_session_id)');
            $this->addSql('ALTER TABLE session ADD CONSTRAINT FK_D044D5D464D4DC82 FOREIGN KEY (induction_session_id) REFERENCES session (id) ON DELETE SET NULL');
        }

        if (!$schema->hasTable('session_subscription_request')) {
            $this->addSql('CREATE TABLE session_subscription_request (id INT AUTO_INCREMENT NOT NULL, user_id INT NOT NULL, session_id INT NOT NULL, access_url_id INT NOT NULL, boss_decided_by_id INT DEFAULT NULL, admin_decided_by_id INT DEFAULT NULL, status SMALLINT NOT NULL, requested_at DATETIME NOT NULL COMMENT \'(DC2Type:datetime)\', boss_decided_at DATETIME DEFAULT NULL COMMENT \'(DC2Type:datetime)\', admin_decided_at DATETIME DEFAULT NULL COMMENT \'(DC2Type:datetime)\', reason LONGTEXT DEFAULT NULL, terms_accepted_at DATETIME DEFAULT NULL COMMENT \'(DC2Type:datetime)\', terms_snapshot LONGTEXT DEFAULT NULL, link_expires_at DATETIME DEFAULT NULL COMMENT \'(DC2Type:datetime)\', INDEX idx_ssr_session_status (session_id, status), INDEX idx_ssr_user_status (user_id, status), INDEX IDX_616C9707A76ED395 (user_id), INDEX IDX_616C9707613FECDF (session_id), INDEX IDX_616C970773444FD5 (access_url_id), INDEX IDX_616C97074D6CCFF9 (boss_decided_by_id), INDEX IDX_616C97073CA9960C (admin_decided_by_id), PRIMARY KEY(id)) DEFAULT CHARACTER SET utf8mb4 COLLATE `utf8mb4_unicode_ci` ENGINE = InnoDB ROW_FORMAT = DYNAMIC');
            $this->addSql('ALTER TABLE session_subscription_request ADD CONSTRAINT FK_616C9707A76ED395 FOREIGN KEY (user_id) REFERENCES user (id) ON DELETE CASCADE');
            $this->addSql('ALTER TABLE session_subscription_request ADD CONSTRAINT FK_616C9707613FECDF FOREIGN KEY (session_id) REFERENCES session (id) ON DELETE CASCADE');
            $this->addSql('ALTER TABLE session_subscription_request ADD CONSTRAINT FK_616C970773444FD5 FOREIGN KEY (access_url_id) REFERENCES access_url (id) ON DELETE CASCADE');
            $this->addSql('ALTER TABLE session_subscription_request ADD CONSTRAINT FK_616C97074D6CCFF9 FOREIGN KEY (boss_decided_by_id) REFERENCES user (id) ON DELETE SET NULL');
            $this->addSql('ALTER TABLE session_subscription_request ADD CONSTRAINT FK_616C97073CA9960C FOREIGN KEY (admin_decided_by_id) REFERENCES user (id) ON DELETE SET NULL');
        }
    }

    public function down(Schema $schema): void
    {
        $this->throwIrreversibleMigrationException('Removing the subscription requests would destroy the recorded decisions.');
    }
}
