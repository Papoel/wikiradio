<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

/**
 * Auto-generated Migration: Please modify to your needs!
 */
final class Version20261225154251 extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'Historique des relances envoyées.';
    }

    public function up(Schema $schema): void
    {
        // this up() migration is auto-generated, please modify it to your needs
        $this->addSql('CREATE TABLE relances (id INT AUTO_INCREMENT NOT NULL, sent_at DATETIME NOT NULL, echeance DATE NOT NULL, etape VARCHAR(20) NOT NULL, sujet VARCHAR(255) NOT NULL, destinataires VARCHAR(400) NOT NULL, automatique TINYINT NOT NULL, lot_id INT DEFAULT NULL, emprunt_id INT DEFAULT NULL, INDEX IDX_C953F137A8CBA5F7 (lot_id), INDEX IDX_C953F137AE7FEF94 (emprunt_id), PRIMARY KEY (id)) DEFAULT CHARACTER SET utf8mb4');
        $this->addSql('ALTER TABLE relances ADD CONSTRAINT FK_C953F137A8CBA5F7 FOREIGN KEY (lot_id) REFERENCES lots (id) ON DELETE CASCADE');
        $this->addSql('ALTER TABLE relances ADD CONSTRAINT FK_C953F137AE7FEF94 FOREIGN KEY (emprunt_id) REFERENCES emprunts (id) ON DELETE CASCADE');
    }

    public function down(Schema $schema): void
    {
        // this down() migration is auto-generated, please modify it to your needs
        $this->addSql('ALTER TABLE relances DROP FOREIGN KEY FK_C953F137A8CBA5F7');
        $this->addSql('ALTER TABLE relances DROP FOREIGN KEY FK_C953F137AE7FEF94');
        $this->addSql('DROP TABLE relances');
    }
}
