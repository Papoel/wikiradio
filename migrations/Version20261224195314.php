<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

/**
 * Auto-generated Migration: Please modify to your needs!
 */
final class Version20261224195314 extends AbstractMigration
{
    public function getDescription(): string
    {
        return '';
    }

    public function up(Schema $schema): void
    {
        // this up() migration is auto-generated, please modify it to your needs
        $this->addSql('CREATE TABLE boites (id INT AUTO_INCREMENT NOT NULL, site VARCHAR(50) NOT NULL, numero VARCHAR(60) NOT NULL, traversee VARCHAR(20) DEFAULT NULL, armoire VARCHAR(20) DEFAULT NULL, etagere VARCHAR(20) DEFAULT NULL, statut VARCHAR(20) NOT NULL, created_at DATETIME NOT NULL, UNIQUE INDEX UNIQ_BOITE_SITE (site, numero), PRIMARY KEY (id)) DEFAULT CHARACTER SET utf8mb4');
        $this->addSql('CREATE TABLE emprunts (id INT AUTO_INCREMENT NOT NULL, emprunteur VARCHAR(120) NOT NULL, entreprise VARCHAR(180) DEFAULT NULL, emprunteur_email VARCHAR(180) DEFAULT NULL, date_sortie DATETIME NOT NULL, date_retour_prevue DATE NOT NULL, date_retour_effective DATETIME DEFAULT NULL, commentaire LONGTEXT DEFAULT NULL, boite_id INT NOT NULL, campagne_id INT DEFAULT NULL, created_by_id INT DEFAULT NULL, INDEX IDX_38FC80D3C43472D (boite_id), INDEX IDX_38FC80D16227374 (campagne_id), INDEX IDX_38FC80DB03A8386 (created_by_id), PRIMARY KEY (id)) DEFAULT CHARACTER SET utf8mb4');
        $this->addSql('ALTER TABLE emprunts ADD CONSTRAINT FK_38FC80D3C43472D FOREIGN KEY (boite_id) REFERENCES boites (id)');
        $this->addSql('ALTER TABLE emprunts ADD CONSTRAINT FK_38FC80D16227374 FOREIGN KEY (campagne_id) REFERENCES campagnes (id) ON DELETE SET NULL');
        $this->addSql('ALTER TABLE emprunts ADD CONSTRAINT FK_38FC80DB03A8386 FOREIGN KEY (created_by_id) REFERENCES users (id)');
    }

    public function down(Schema $schema): void
    {
        // this down() migration is auto-generated, please modify it to your needs
        $this->addSql('ALTER TABLE emprunts DROP FOREIGN KEY FK_38FC80D3C43472D');
        $this->addSql('ALTER TABLE emprunts DROP FOREIGN KEY FK_38FC80D16227374');
        $this->addSql('ALTER TABLE emprunts DROP FOREIGN KEY FK_38FC80DB03A8386');
        $this->addSql('DROP TABLE boites');
        $this->addSql('DROP TABLE emprunts');
    }
}
