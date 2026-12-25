<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

final class Version20261224200000 extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'Élargit les colonnes trop étroites constatées sur les données réelles (repere, iso, visite, traversee, systeme)';
    }

    public function up(Schema $schema): void
    {
        $this->addSql(<<<'SQL'
            ALTER TABLE radiogrammes
                MODIFY systeme VARCHAR(12) NOT NULL,
                MODIFY iso VARCHAR(32) DEFAULT NULL,
                MODIFY repere VARCHAR(64) NOT NULL,
                MODIFY visite VARCHAR(16) DEFAULT NULL,
                MODIFY traversee VARCHAR(20) NOT NULL
        SQL);
        $this->addSql(<<<'SQL'
            ALTER TABLE radiogrammes_errors
                MODIFY systeme VARCHAR(12) NOT NULL,
                MODIFY iso VARCHAR(32) DEFAULT NULL,
                MODIFY repere VARCHAR(64) NOT NULL,
                MODIFY visite VARCHAR(16) DEFAULT NULL,
                MODIFY traversee VARCHAR(20) DEFAULT NULL
        SQL);
    }

    public function down(Schema $schema): void
    {
        $this->addSql(<<<'SQL'
            ALTER TABLE radiogrammes
                MODIFY systeme VARCHAR(3) NOT NULL,
                MODIFY iso VARCHAR(12) DEFAULT NULL,
                MODIFY repere VARCHAR(20) NOT NULL,
                MODIFY visite VARCHAR(6) DEFAULT NULL,
                MODIFY traversee VARCHAR(5) NOT NULL
        SQL);
        $this->addSql(<<<'SQL'
            ALTER TABLE radiogrammes_errors
                MODIFY systeme VARCHAR(3) NOT NULL,
                MODIFY iso VARCHAR(12) DEFAULT NULL,
                MODIFY repere VARCHAR(20) NOT NULL,
                MODIFY visite VARCHAR(6) DEFAULT NULL,
                MODIFY traversee VARCHAR(5) DEFAULT NULL
        SQL);
    }
}
