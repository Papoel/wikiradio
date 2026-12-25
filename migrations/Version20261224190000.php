<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

final class Version20261224190000 extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'Ajoute le site (centrale nucléaire) aux tables radiogrammes et radiogrammes_errors, et la colonne pp à radiogrammes_errors';
    }

    public function up(Schema $schema): void
    {
        $this->addSql(<<<'SQL'
            ALTER TABLE radiogrammes ADD site VARCHAR(50) NOT NULL
        SQL);
        $this->addSql(<<<'SQL'
            ALTER TABLE radiogrammes_errors ADD site VARCHAR(50) NOT NULL, ADD pp VARCHAR(3) DEFAULT NULL
        SQL);
    }

    public function down(Schema $schema): void
    {
        $this->addSql(<<<'SQL'
            ALTER TABLE radiogrammes DROP site
        SQL);
        $this->addSql(<<<'SQL'
            ALTER TABLE radiogrammes_errors DROP site, DROP pp
        SQL);
    }
}
