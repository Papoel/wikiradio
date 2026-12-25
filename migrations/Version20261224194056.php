<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

/**
 * Auto-generated Migration: Please modify to your needs!
 */
final class Version20261224194056 extends AbstractMigration
{
    public function getDescription(): string
    {
        return '';
    }

    public function up(Schema $schema): void
    {
        // this up() migration is auto-generated, please modify it to your needs
        $this->addSql('CREATE TABLE campagnes (id INT AUTO_INCREMENT NOT NULL, nom VARCHAR(180) NOT NULL, site VARCHAR(50) NOT NULL, entreprise VARCHAR(180) DEFAULT NULL, statut VARCHAR(20) NOT NULL, created_at DATETIME NOT NULL, created_by_id INT NOT NULL, INDEX IDX_EF89E107B03A8386 (created_by_id), PRIMARY KEY (id)) DEFAULT CHARACTER SET utf8mb4');
        $this->addSql('CREATE TABLE campagnes_soudures (id INT AUTO_INCREMENT NOT NULL, position INT NOT NULL, statut VARCHAR(20) NOT NULL, campagne_id INT NOT NULL, radiogramme_id INT NOT NULL, UNIQUE INDEX UNIQ_CAMPAGNE_RADIOGRAMME (campagne_id, radiogramme_id), INDEX IDX_280B603D16227374 (campagne_id), INDEX IDX_280B603D92782479 (radiogramme_id), PRIMARY KEY (id)) DEFAULT CHARACTER SET utf8mb4');
        $this->addSql('ALTER TABLE campagnes ADD CONSTRAINT FK_EF89E107B03A8386 FOREIGN KEY (created_by_id) REFERENCES users (id)');
        $this->addSql('ALTER TABLE campagnes_soudures ADD CONSTRAINT FK_280B603D16227374 FOREIGN KEY (campagne_id) REFERENCES campagnes (id) ON DELETE CASCADE');
        $this->addSql('ALTER TABLE campagnes_soudures ADD CONSTRAINT FK_280B603D92782479 FOREIGN KEY (radiogramme_id) REFERENCES radiogrammes (id)');
    }

    public function down(Schema $schema): void
    {
        // this down() migration is auto-generated, please modify it to your needs
        $this->addSql('ALTER TABLE campagnes DROP FOREIGN KEY FK_EF89E107B03A8386');
        $this->addSql('ALTER TABLE campagnes_soudures DROP FOREIGN KEY FK_280B603D16227374');
        $this->addSql('ALTER TABLE campagnes_soudures DROP FOREIGN KEY FK_280B603D92782479');
        $this->addSql('DROP TABLE campagnes');
        $this->addSql('DROP TABLE campagnes_soudures');
    }
}
