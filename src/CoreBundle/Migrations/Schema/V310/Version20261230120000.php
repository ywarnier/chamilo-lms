<?php

declare(strict_types=1);

/* For licensing terms, see /license.txt */

namespace Chamilo\CoreBundle\Migrations\Schema\V310;

use Chamilo\CoreBundle\Migrations\AbstractMigrationChamilo;
use Doctrine\DBAL\Schema\Schema;

/**
 * SIS people tables and assignable SIS roles. Always applied, even when sis.enabled is false.
 */
final class Version20261230120000 extends AbstractMigrationChamilo
{
    public function getDescription(): string
    {
        return 'Add sis_person and sis_guardian tables, and the SIS_MANAGER / SIS_SALARIES roles.';
    }

    public function up(Schema $schema): void
    {
        if (!$schema->hasTable('sis_person')) {
            $this->addSql('CREATE TABLE sis_person (id INT AUTO_INCREMENT NOT NULL, user_id INT NOT NULL, created_by INT DEFAULT NULL, updated_by INT DEFAULT NULL, is_student TINYINT(1) NOT NULL, is_staff TINYINT(1) NOT NULL, is_guardian TINYINT(1) NOT NULL, student_number VARCHAR(64) DEFAULT NULL, staff_number VARCHAR(64) DEFAULT NULL, job_title VARCHAR(255) DEFAULT NULL, contract_type VARCHAR(64) DEFAULT NULL, national_register_number VARCHAR(11) DEFAULT NULL, cfwb_id VARCHAR(64) DEFAULT NULL, created_at DATETIME NOT NULL, updated_at DATETIME NOT NULL, UNIQUE INDEX uniq_sis_person_user (user_id), INDEX IDX_SIS_PERSON_CREATED_BY (created_by), INDEX IDX_SIS_PERSON_UPDATED_BY (updated_by), PRIMARY KEY(id)) DEFAULT CHARACTER SET utf8mb4 COLLATE `utf8mb4_unicode_ci` ENGINE = InnoDB');
            $this->addSql('ALTER TABLE sis_person ADD CONSTRAINT FK_SIS_PERSON_USER FOREIGN KEY (user_id) REFERENCES user (id) ON DELETE CASCADE');
            $this->addSql('ALTER TABLE sis_person ADD CONSTRAINT FK_SIS_PERSON_CREATED_BY FOREIGN KEY (created_by) REFERENCES user (id) ON DELETE SET NULL');
            $this->addSql('ALTER TABLE sis_person ADD CONSTRAINT FK_SIS_PERSON_UPDATED_BY FOREIGN KEY (updated_by) REFERENCES user (id) ON DELETE SET NULL');
        }

        if (!$schema->hasTable('sis_guardian')) {
            $this->addSql('CREATE TABLE sis_guardian (id INT AUTO_INCREMENT NOT NULL, guardian_user_id INT NOT NULL, student_user_id INT NOT NULL, created_by INT DEFAULT NULL, updated_by INT DEFAULT NULL, relationship_type VARCHAR(64) NOT NULL, is_payer TINYINT(1) NOT NULL, payer_share DOUBLE PRECISION DEFAULT NULL, created_at DATETIME NOT NULL, updated_at DATETIME NOT NULL, UNIQUE INDEX uniq_sis_guardian_pair (guardian_user_id, student_user_id), INDEX IDX_SIS_GUARDIAN_STUDENT (student_user_id), INDEX IDX_SIS_GUARDIAN_CREATED_BY (created_by), INDEX IDX_SIS_GUARDIAN_UPDATED_BY (updated_by), PRIMARY KEY(id)) DEFAULT CHARACTER SET utf8mb4 COLLATE `utf8mb4_unicode_ci` ENGINE = InnoDB');
            $this->addSql('ALTER TABLE sis_guardian ADD CONSTRAINT FK_SIS_GUARDIAN_GUARDIAN FOREIGN KEY (guardian_user_id) REFERENCES user (id) ON DELETE CASCADE');
            $this->addSql('ALTER TABLE sis_guardian ADD CONSTRAINT FK_SIS_GUARDIAN_STUDENT FOREIGN KEY (student_user_id) REFERENCES user (id) ON DELETE CASCADE');
            $this->addSql('ALTER TABLE sis_guardian ADD CONSTRAINT FK_SIS_GUARDIAN_CREATED_BY FOREIGN KEY (created_by) REFERENCES user (id) ON DELETE SET NULL');
            $this->addSql('ALTER TABLE sis_guardian ADD CONSTRAINT FK_SIS_GUARDIAN_UPDATED_BY FOREIGN KEY (updated_by) REFERENCES user (id) ON DELETE SET NULL');
        }

        if ($schema->hasTable('role')) {
            $this->addSql("INSERT INTO role (code, constant_value, title, description, system_role) SELECT 'SIS_MANAGER', 11, 'SIS manager', 'Manages the Student Information System', 0 FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM role WHERE code = 'SIS_MANAGER')");
            $this->addSql("INSERT INTO role (code, constant_value, title, description, system_role) SELECT 'SIS_SALARIES', 12, 'SIS salaries', 'Manages SIS staff salaries', 0 FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM role WHERE code = 'SIS_SALARIES')");
        }
    }

    public function down(Schema $schema): void
    {
        if ($schema->hasTable('sis_guardian')) {
            $this->addSql('DROP TABLE sis_guardian');
        }
        if ($schema->hasTable('sis_person')) {
            $this->addSql('DROP TABLE sis_person');
        }
        if ($schema->hasTable('role')) {
            $this->addSql("DELETE FROM role WHERE code IN ('SIS_MANAGER', 'SIS_SALARIES')");
        }
    }
}
