<?php

declare(strict_types=1);

/* For licensing terms, see /license.txt */

namespace Chamilo\CoreBundle\Migrations\Schema\V310;

use Chamilo\CoreBundle\Migrations\AbstractMigrationChamilo;
use Doctrine\DBAL\Schema\Schema;

/**
 * SIS organisations, enrollment facts used by headcount reports, and the person link.
 * Always applied, even when sis.enabled is false.
 */
final class Version20261230180000 extends AbstractMigrationChamilo
{
    public function getDescription(): string
    {
        return 'Add sis_organisation and enrollment / headcount fields on sis_person.';
    }

    public function up(Schema $schema): void
    {
        if (!$schema->hasTable('sis_organisation')) {
            $this->addSql('CREATE TABLE sis_organisation (id INT AUTO_INCREMENT NOT NULL, created_by INT DEFAULT NULL, updated_by INT DEFAULT NULL, name VARCHAR(255) NOT NULL, code VARCHAR(64) DEFAULT NULL, created_at DATETIME NOT NULL, updated_at DATETIME NOT NULL, INDEX IDX_SIS_ORG_CREATED_BY (created_by), INDEX IDX_SIS_ORG_UPDATED_BY (updated_by), PRIMARY KEY(id)) DEFAULT CHARACTER SET utf8mb4 COLLATE `utf8mb4_unicode_ci` ENGINE = InnoDB');
            $this->addSql('ALTER TABLE sis_organisation ADD CONSTRAINT FK_SIS_ORG_CREATED_BY FOREIGN KEY (created_by) REFERENCES user (id) ON DELETE SET NULL');
            $this->addSql('ALTER TABLE sis_organisation ADD CONSTRAINT FK_SIS_ORG_UPDATED_BY FOREIGN KEY (updated_by) REFERENCES user (id) ON DELETE SET NULL');
        }

        if ($schema->hasTable('sis_person')) {
            $table = $schema->getTable('sis_person');
            if (!$table->hasColumn('organisation_id')) {
                $this->addSql('ALTER TABLE sis_person ADD organisation_id INT DEFAULT NULL, ADD enrolled_at DATE DEFAULT NULL, ADD left_at DATE DEFAULT NULL, ADD pupil_status VARCHAR(16) DEFAULT NULL, ADD education_level VARCHAR(32) DEFAULT NULL, ADD implantation VARCHAR(255) DEFAULT NULL');
                $this->addSql('ALTER TABLE sis_person ADD CONSTRAINT FK_SIS_PERSON_ORGANISATION FOREIGN KEY (organisation_id) REFERENCES sis_organisation (id) ON DELETE SET NULL');
                $this->addSql('CREATE INDEX IDX_SIS_PERSON_ORGANISATION ON sis_person (organisation_id)');
            }
        }
    }

    public function down(Schema $schema): void
    {
        if ($schema->hasTable('sis_person') && $schema->getTable('sis_person')->hasColumn('organisation_id')) {
            $this->addSql('ALTER TABLE sis_person DROP FOREIGN KEY FK_SIS_PERSON_ORGANISATION');
            $this->addSql('DROP INDEX IDX_SIS_PERSON_ORGANISATION ON sis_person');
            $this->addSql('ALTER TABLE sis_person DROP organisation_id, DROP enrolled_at, DROP left_at, DROP pupil_status, DROP education_level, DROP implantation');
        }
        if ($schema->hasTable('sis_organisation')) {
            $this->addSql('DROP TABLE sis_organisation');
        }
    }
}
