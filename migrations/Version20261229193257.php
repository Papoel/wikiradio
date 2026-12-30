<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

/**
 * Auto-generated Migration: Please modify to your needs!
 */
final class Version20261229193257 extends AbstractMigration
{
    public function getDescription(): string
    {
        return '';
    }

    public function up(Schema $schema): void
    {
        // this up() migration is auto-generated, please modify it to your needs
        $this->addSql('CREATE TABLE boites (id INT AUTO_INCREMENT NOT NULL, site VARCHAR(50) NOT NULL, numero VARCHAR(60) NOT NULL, traversee VARCHAR(20) DEFAULT NULL, armoire VARCHAR(20) DEFAULT NULL, etagere VARCHAR(20) DEFAULT NULL, statut VARCHAR(20) NOT NULL, created_at DATETIME NOT NULL, UNIQUE INDEX UNIQ_BOITE_SITE (site, numero), PRIMARY KEY (id)) DEFAULT CHARACTER SET utf8mb4');
        $this->addSql('CREATE TABLE campagnes (id INT AUTO_INCREMENT NOT NULL, nom VARCHAR(180) NOT NULL, site VARCHAR(50) NOT NULL, statut VARCHAR(20) NOT NULL, date_debut DATETIME DEFAULT NULL, date_fin DATETIME DEFAULT NULL, created_at DATETIME NOT NULL, created_by_id INT NOT NULL, INDEX IDX_EF89E107B03A8386 (created_by_id), PRIMARY KEY (id)) DEFAULT CHARACTER SET utf8mb4');
        $this->addSql('CREATE TABLE campagnes_soudures (id INT AUTO_INCREMENT NOT NULL, position INT NOT NULL, statut VARCHAR(20) NOT NULL, campagne_id INT NOT NULL, lot_id INT DEFAULT NULL, radiogramme_id INT NOT NULL, UNIQUE INDEX UNIQ_CAMPAGNE_RADIOGRAMME (campagne_id, radiogramme_id), INDEX IDX_280B603D16227374 (campagne_id), INDEX IDX_280B603DA8CBA5F7 (lot_id), INDEX IDX_280B603D92782479 (radiogramme_id), PRIMARY KEY (id)) DEFAULT CHARACTER SET utf8mb4');
        $this->addSql('CREATE TABLE emprunts (id INT AUTO_INCREMENT NOT NULL, emprunteur VARCHAR(120) NOT NULL, entreprise VARCHAR(180) DEFAULT NULL, emprunteur_email VARCHAR(180) DEFAULT NULL, date_sortie DATETIME NOT NULL, date_retour_prevue DATE NOT NULL, date_retour_effective DATETIME DEFAULT NULL, commentaire LONGTEXT DEFAULT NULL, boite_id INT NOT NULL, campagne_id INT DEFAULT NULL, lot_id INT DEFAULT NULL, created_by_id INT DEFAULT NULL, INDEX IDX_38FC80D3C43472D (boite_id), INDEX IDX_38FC80D16227374 (campagne_id), INDEX IDX_38FC80DA8CBA5F7 (lot_id), INDEX IDX_38FC80DB03A8386 (created_by_id), PRIMARY KEY (id)) DEFAULT CHARACTER SET utf8mb4');
        $this->addSql('CREATE TABLE lots (id INT AUTO_INCREMENT NOT NULL, entreprise VARCHAR(180) NOT NULL, responsable_nom VARCHAR(120) DEFAULT NULL, responsable_email VARCHAR(180) DEFAULT NULL, date_retour_prevue DATE DEFAULT NULL, campagne_id INT NOT NULL, responsable_id INT DEFAULT NULL, INDEX IDX_916087CE16227374 (campagne_id), INDEX IDX_916087CE53C59D72 (responsable_id), PRIMARY KEY (id)) DEFAULT CHARACTER SET utf8mb4');
        $this->addSql('CREATE TABLE mouvements (id INT AUTO_INCREMENT NOT NULL, type VARCHAR(40) NOT NULL, description LONGTEXT NOT NULL, objet VARCHAR(255) DEFAULT NULL, objet_id INT DEFAULT NULL, details JSON DEFAULT NULL, created_at DATETIME NOT NULL, user_id INT DEFAULT NULL, INDEX IDX_DA34835CA76ED395 (user_id), PRIMARY KEY (id)) DEFAULT CHARACTER SET utf8mb4');
        $this->addSql('CREATE TABLE observations (id INT AUTO_INCREMENT NOT NULL, texte LONGTEXT NOT NULL, statut VARCHAR(20) NOT NULL, created_at DATETIME NOT NULL, traitee_le DATETIME DEFAULT NULL, reponse LONGTEXT DEFAULT NULL, boite_id INT NOT NULL, auteur_id INT NOT NULL, traitee_par_id INT DEFAULT NULL, INDEX IDX_BBC15BA83C43472D (boite_id), INDEX IDX_BBC15BA860BB6FE6 (auteur_id), INDEX IDX_BBC15BA83338F50D (traitee_par_id), PRIMARY KEY (id)) DEFAULT CHARACTER SET utf8mb4');
        $this->addSql('CREATE TABLE radiogrammes (traversee VARCHAR(20) NOT NULL, unique_value VARCHAR(255) DEFAULT NULL, id INT AUTO_INCREMENT NOT NULL, site VARCHAR(50) NOT NULL, tranche INT NOT NULL, systeme VARCHAR(12) NOT NULL, ligne VARCHAR(255) DEFAULT NULL, bigramme VARCHAR(2) DEFAULT NULL, pp VARCHAR(3) DEFAULT NULL, iso VARCHAR(32) DEFAULT NULL, repere VARCHAR(64) NOT NULL, visite VARCHAR(16) DEFAULT NULL, armoire VARCHAR(5) DEFAULT NULL, etagere VARCHAR(5) DEFAULT NULL, boite VARCHAR(20) DEFAULT NULL, oi VARCHAR(20) DEFAULT NULL, date DATE DEFAULT NULL, rf VARCHAR(255) DEFAULT NULL, is_ips TINYINT NOT NULL, is_qs TINYINT NOT NULL, cpp VARCHAR(255) DEFAULT NULL, csp VARCHAR(255) DEFAULT NULL, commande VARCHAR(255) DEFAULT NULL, titulaire VARCHAR(255) NOT NULL, observation LONGTEXT DEFAULT NULL, UNIQUE INDEX UNIQ_F795F98B14079C24 (unique_value), PRIMARY KEY (id)) DEFAULT CHARACTER SET utf8mb4');
        $this->addSql('CREATE TABLE radiogrammes_errors (traversee VARCHAR(20) DEFAULT NULL, unique_value VARCHAR(255) DEFAULT NULL, error_type VARCHAR(255) NOT NULL, error_message LONGTEXT DEFAULT NULL, created_at DATETIME NOT NULL, updated_at DATETIME DEFAULT NULL, is_resolved TINYINT NOT NULL, fichier VARCHAR(255) DEFAULT NULL, ligne_source INT DEFAULT NULL, import_token VARCHAR(32) DEFAULT NULL, donnees JSON DEFAULT NULL, id INT AUTO_INCREMENT NOT NULL, site VARCHAR(50) NOT NULL, tranche INT NOT NULL, systeme VARCHAR(12) NOT NULL, ligne VARCHAR(255) DEFAULT NULL, bigramme VARCHAR(2) DEFAULT NULL, pp VARCHAR(3) DEFAULT NULL, iso VARCHAR(32) DEFAULT NULL, repere VARCHAR(64) NOT NULL, visite VARCHAR(16) DEFAULT NULL, armoire VARCHAR(5) DEFAULT NULL, etagere VARCHAR(5) DEFAULT NULL, boite VARCHAR(20) DEFAULT NULL, oi VARCHAR(20) DEFAULT NULL, date DATE DEFAULT NULL, rf VARCHAR(255) DEFAULT NULL, is_ips TINYINT NOT NULL, is_qs TINYINT NOT NULL, cpp VARCHAR(255) DEFAULT NULL, csp VARCHAR(255) DEFAULT NULL, commande VARCHAR(255) DEFAULT NULL, titulaire VARCHAR(255) NOT NULL, observation LONGTEXT DEFAULT NULL, PRIMARY KEY (id)) DEFAULT CHARACTER SET utf8mb4');
        $this->addSql('CREATE TABLE relances (id INT AUTO_INCREMENT NOT NULL, sent_at DATETIME NOT NULL, echeance DATE NOT NULL, etape VARCHAR(20) NOT NULL, sujet VARCHAR(255) NOT NULL, destinataires VARCHAR(400) NOT NULL, automatique TINYINT NOT NULL, lot_id INT DEFAULT NULL, emprunt_id INT DEFAULT NULL, INDEX IDX_C953F137A8CBA5F7 (lot_id), INDEX IDX_C953F137AE7FEF94 (emprunt_id), PRIMARY KEY (id)) DEFAULT CHARACTER SET utf8mb4');
        $this->addSql('CREATE TABLE users (id INT AUTO_INCREMENT NOT NULL, email LONGBLOB NOT NULL, email_index VARCHAR(64) NOT NULL, nom VARCHAR(180) DEFAULT NULL, roles JSON NOT NULL, password VARCHAR(255) NOT NULL, sites JSON NOT NULL, created_at DATETIME NOT NULL, UNIQUE INDEX UNIQ_IDENTIFIER_EMAIL (email_index), INDEX IDX_USER_EMAIL_INDEX (email_index), PRIMARY KEY (id)) DEFAULT CHARACTER SET utf8mb4');
        $this->addSql('CREATE TABLE key_management_data_keys (id BINARY(16) NOT NULL, scope VARCHAR(191) NOT NULL, key_material LONGBLOB NOT NULL, master_key_id VARCHAR(255) NOT NULL, client VARCHAR(64) NOT NULL, binding BINARY(32) NOT NULL, INDEX key_management_data_keys_scope_idx (scope, id), PRIMARY KEY (id))');
        $this->addSql('ALTER TABLE campagnes ADD CONSTRAINT FK_EF89E107B03A8386 FOREIGN KEY (created_by_id) REFERENCES users (id)');
        $this->addSql('ALTER TABLE campagnes_soudures ADD CONSTRAINT FK_280B603D16227374 FOREIGN KEY (campagne_id) REFERENCES campagnes (id) ON DELETE CASCADE');
        $this->addSql('ALTER TABLE campagnes_soudures ADD CONSTRAINT FK_280B603DA8CBA5F7 FOREIGN KEY (lot_id) REFERENCES lots (id) ON DELETE SET NULL');
        $this->addSql('ALTER TABLE campagnes_soudures ADD CONSTRAINT FK_280B603D92782479 FOREIGN KEY (radiogramme_id) REFERENCES radiogrammes (id)');
        $this->addSql('ALTER TABLE emprunts ADD CONSTRAINT FK_38FC80D3C43472D FOREIGN KEY (boite_id) REFERENCES boites (id)');
        $this->addSql('ALTER TABLE emprunts ADD CONSTRAINT FK_38FC80D16227374 FOREIGN KEY (campagne_id) REFERENCES campagnes (id) ON DELETE SET NULL');
        $this->addSql('ALTER TABLE emprunts ADD CONSTRAINT FK_38FC80DA8CBA5F7 FOREIGN KEY (lot_id) REFERENCES lots (id) ON DELETE SET NULL');
        $this->addSql('ALTER TABLE emprunts ADD CONSTRAINT FK_38FC80DB03A8386 FOREIGN KEY (created_by_id) REFERENCES users (id)');
        $this->addSql('ALTER TABLE lots ADD CONSTRAINT FK_916087CE16227374 FOREIGN KEY (campagne_id) REFERENCES campagnes (id) ON DELETE CASCADE');
        $this->addSql('ALTER TABLE lots ADD CONSTRAINT FK_916087CE53C59D72 FOREIGN KEY (responsable_id) REFERENCES users (id)');
        $this->addSql('ALTER TABLE mouvements ADD CONSTRAINT FK_DA34835CA76ED395 FOREIGN KEY (user_id) REFERENCES users (id)');
        $this->addSql('ALTER TABLE observations ADD CONSTRAINT FK_BBC15BA83C43472D FOREIGN KEY (boite_id) REFERENCES boites (id)');
        $this->addSql('ALTER TABLE observations ADD CONSTRAINT FK_BBC15BA860BB6FE6 FOREIGN KEY (auteur_id) REFERENCES users (id)');
        $this->addSql('ALTER TABLE observations ADD CONSTRAINT FK_BBC15BA83338F50D FOREIGN KEY (traitee_par_id) REFERENCES users (id)');
        $this->addSql('ALTER TABLE relances ADD CONSTRAINT FK_C953F137A8CBA5F7 FOREIGN KEY (lot_id) REFERENCES lots (id) ON DELETE CASCADE');
        $this->addSql('ALTER TABLE relances ADD CONSTRAINT FK_C953F137AE7FEF94 FOREIGN KEY (emprunt_id) REFERENCES emprunts (id) ON DELETE CASCADE');
    }

    public function down(Schema $schema): void
    {
        // this down() migration is auto-generated, please modify it to your needs
        $this->addSql('ALTER TABLE campagnes DROP FOREIGN KEY FK_EF89E107B03A8386');
        $this->addSql('ALTER TABLE campagnes_soudures DROP FOREIGN KEY FK_280B603D16227374');
        $this->addSql('ALTER TABLE campagnes_soudures DROP FOREIGN KEY FK_280B603DA8CBA5F7');
        $this->addSql('ALTER TABLE campagnes_soudures DROP FOREIGN KEY FK_280B603D92782479');
        $this->addSql('ALTER TABLE emprunts DROP FOREIGN KEY FK_38FC80D3C43472D');
        $this->addSql('ALTER TABLE emprunts DROP FOREIGN KEY FK_38FC80D16227374');
        $this->addSql('ALTER TABLE emprunts DROP FOREIGN KEY FK_38FC80DA8CBA5F7');
        $this->addSql('ALTER TABLE emprunts DROP FOREIGN KEY FK_38FC80DB03A8386');
        $this->addSql('ALTER TABLE lots DROP FOREIGN KEY FK_916087CE16227374');
        $this->addSql('ALTER TABLE lots DROP FOREIGN KEY FK_916087CE53C59D72');
        $this->addSql('ALTER TABLE mouvements DROP FOREIGN KEY FK_DA34835CA76ED395');
        $this->addSql('ALTER TABLE observations DROP FOREIGN KEY FK_BBC15BA83C43472D');
        $this->addSql('ALTER TABLE observations DROP FOREIGN KEY FK_BBC15BA860BB6FE6');
        $this->addSql('ALTER TABLE observations DROP FOREIGN KEY FK_BBC15BA83338F50D');
        $this->addSql('ALTER TABLE relances DROP FOREIGN KEY FK_C953F137A8CBA5F7');
        $this->addSql('ALTER TABLE relances DROP FOREIGN KEY FK_C953F137AE7FEF94');
        $this->addSql('DROP TABLE boites');
        $this->addSql('DROP TABLE campagnes');
        $this->addSql('DROP TABLE campagnes_soudures');
        $this->addSql('DROP TABLE emprunts');
        $this->addSql('DROP TABLE lots');
        $this->addSql('DROP TABLE mouvements');
        $this->addSql('DROP TABLE observations');
        $this->addSql('DROP TABLE radiogrammes');
        $this->addSql('DROP TABLE radiogrammes_errors');
        $this->addSql('DROP TABLE relances');
        $this->addSql('DROP TABLE users');
        $this->addSql('DROP TABLE key_management_data_keys');
    }
}
