<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

final class Version20261225141445 extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'Lots par entreprise : reprise de l\'entreprise et du responsable des campagnes, puis suppression de ces colonnes.';
    }

    // MariaDB valide implicitement la transaction à chaque instruction DDL.
    public function isTransactional(): bool
    {
        return false;
    }

    public function up(Schema $schema): void
    {
        $this->addSql('CREATE TABLE lots (id INT AUTO_INCREMENT NOT NULL, entreprise VARCHAR(180) NOT NULL, responsable_nom VARCHAR(120) DEFAULT NULL, responsable_email VARCHAR(180) DEFAULT NULL, date_retour_prevue DATE DEFAULT NULL, campagne_id INT NOT NULL, INDEX IDX_916087CE16227374 (campagne_id), PRIMARY KEY (id)) DEFAULT CHARACTER SET utf8mb4');
        $this->addSql('ALTER TABLE lots ADD CONSTRAINT FK_916087CE16227374 FOREIGN KEY (campagne_id) REFERENCES campagnes (id) ON DELETE CASCADE');
        $this->addSql('ALTER TABLE campagnes_soudures ADD lot_id INT DEFAULT NULL');
        $this->addSql('ALTER TABLE campagnes_soudures ADD CONSTRAINT FK_280B603DA8CBA5F7 FOREIGN KEY (lot_id) REFERENCES lots (id) ON DELETE SET NULL');
        $this->addSql('CREATE INDEX IDX_280B603DA8CBA5F7 ON campagnes_soudures (lot_id)');
        $this->addSql('ALTER TABLE emprunts ADD lot_id INT DEFAULT NULL');
        $this->addSql('ALTER TABLE emprunts ADD CONSTRAINT FK_38FC80DA8CBA5F7 FOREIGN KEY (lot_id) REFERENCES lots (id) ON DELETE SET NULL');
        $this->addSql('CREATE INDEX IDX_38FC80DA8CBA5F7 ON emprunts (lot_id)');

        $this->addSql(<<<'SQL'
            INSERT INTO lots (campagne_id, entreprise, responsable_nom, responsable_email, date_retour_prevue)
            SELECT c.id,
                   COALESCE(NULLIF(c.entreprise, ''), NULLIF(c.responsable_nom, ''), 'Entreprise à renseigner'),
                   c.responsable_nom,
                   c.responsable_email,
                   COALESCE(DATE(c.date_fin), (SELECT MAX(e.date_retour_prevue) FROM emprunts e WHERE e.campagne_id = c.id))
            FROM campagnes c
            WHERE COALESCE(c.entreprise, c.responsable_nom, c.responsable_email) IS NOT NULL
            SQL);
        $this->addSql('UPDATE campagnes_soudures s JOIN lots l ON l.campagne_id = s.campagne_id SET s.lot_id = l.id');
        $this->addSql('UPDATE emprunts e JOIN lots l ON l.campagne_id = e.campagne_id SET e.lot_id = l.id');

        $this->addSql('ALTER TABLE campagnes DROP entreprise, DROP responsable_nom, DROP responsable_email');
    }

    public function down(Schema $schema): void
    {
        $this->addSql('ALTER TABLE campagnes ADD entreprise VARCHAR(180) DEFAULT NULL, ADD responsable_nom VARCHAR(120) DEFAULT NULL, ADD responsable_email VARCHAR(180) DEFAULT NULL');
        // Une campagne ne porte qu'une entreprise : seul le premier lot est conservé.
        $this->addSql('UPDATE campagnes c JOIN lots l ON l.id = (SELECT MIN(id) FROM lots WHERE campagne_id = c.id) SET c.entreprise = l.entreprise, c.responsable_nom = l.responsable_nom, c.responsable_email = l.responsable_email');
        $this->addSql('ALTER TABLE campagnes_soudures DROP FOREIGN KEY FK_280B603DA8CBA5F7');
        $this->addSql('DROP INDEX IDX_280B603DA8CBA5F7 ON campagnes_soudures');
        $this->addSql('ALTER TABLE campagnes_soudures DROP lot_id');
        $this->addSql('ALTER TABLE emprunts DROP FOREIGN KEY FK_38FC80DA8CBA5F7');
        $this->addSql('DROP INDEX IDX_38FC80DA8CBA5F7 ON emprunts');
        $this->addSql('ALTER TABLE emprunts DROP lot_id');
        $this->addSql('ALTER TABLE lots DROP FOREIGN KEY FK_916087CE16227374');
        $this->addSql('DROP TABLE lots');
    }
}
