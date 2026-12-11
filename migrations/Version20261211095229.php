<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

/**
 * Auto-generated Migration: Please modify to your needs!
 */
final class Version20261211095229 extends AbstractMigration
{
    public function getDescription(): string
    {
        return '';
    }

    public function up(Schema $schema): void
    {
        // this up() migration is auto-generated, please modify it to your needs
        $this->addSql('CREATE TABLE compte (id INT AUTO_INCREMENT NOT NULL, rib VARCHAR(20) NOT NULL, type VARCHAR(20) NOT NULL, solde NUMERIC(15, 3) NOT NULL, date_creation DATETIME NOT NULL, statut VARCHAR(20) NOT NULL, client_id INT NOT NULL, INDEX IDX_CFF6526019EB6921 (client_id), PRIMARY KEY (id)) DEFAULT CHARACTER SET utf8mb4');
        $this->addSql('CREATE TABLE demande_service (id INT AUTO_INCREMENT NOT NULL, date_demande DATETIME NOT NULL, statut VARCHAR(20) NOT NULL, justificatif VARCHAR(255) DEFAULT NULL, commentaire LONGTEXT DEFAULT NULL, date_traitement DATETIME DEFAULT NULL, client_id INT NOT NULL, service_id INT NOT NULL, INDEX IDX_D16A217D19EB6921 (client_id), INDEX IDX_D16A217DED5CA9E6 (service_id), PRIMARY KEY (id)) DEFAULT CHARACTER SET utf8mb4');
        $this->addSql('CREATE TABLE service (id INT AUTO_INCREMENT NOT NULL, nom VARCHAR(100) NOT NULL, description LONGTEXT NOT NULL, categorie VARCHAR(50) NOT NULL, frais NUMERIC(10, 3) NOT NULL, image VARCHAR(255) DEFAULT NULL, is_disponible TINYINT NOT NULL, PRIMARY KEY (id)) DEFAULT CHARACTER SET utf8mb4');
        $this->addSql('CREATE TABLE transaction (id INT AUTO_INCREMENT NOT NULL, reference VARCHAR(30) NOT NULL, montant NUMERIC(15, 3) NOT NULL, type VARCHAR(20) NOT NULL, motif VARCHAR(255) DEFAULT NULL, date_transaction DATETIME NOT NULL, statut VARCHAR(20) NOT NULL, compte_source_id INT DEFAULT NULL, compte_destination_id INT DEFAULT NULL, INDEX IDX_723705D156B22253 (compte_source_id), INDEX IDX_723705D14105B733 (compte_destination_id), PRIMARY KEY (id)) DEFAULT CHARACTER SET utf8mb4');
        $this->addSql('ALTER TABLE compte ADD CONSTRAINT FK_CFF6526019EB6921 FOREIGN KEY (client_id) REFERENCES user (id)');
        $this->addSql('ALTER TABLE demande_service ADD CONSTRAINT FK_D16A217D19EB6921 FOREIGN KEY (client_id) REFERENCES user (id)');
        $this->addSql('ALTER TABLE demande_service ADD CONSTRAINT FK_D16A217DED5CA9E6 FOREIGN KEY (service_id) REFERENCES service (id)');
        $this->addSql('ALTER TABLE transaction ADD CONSTRAINT FK_723705D156B22253 FOREIGN KEY (compte_source_id) REFERENCES compte (id)');
        $this->addSql('ALTER TABLE transaction ADD CONSTRAINT FK_723705D14105B733 FOREIGN KEY (compte_destination_id) REFERENCES compte (id)');
    }

    public function down(Schema $schema): void
    {
        // this down() migration is auto-generated, please modify it to your needs
        $this->addSql('ALTER TABLE compte DROP FOREIGN KEY FK_CFF6526019EB6921');
        $this->addSql('ALTER TABLE demande_service DROP FOREIGN KEY FK_D16A217D19EB6921');
        $this->addSql('ALTER TABLE demande_service DROP FOREIGN KEY FK_D16A217DED5CA9E6');
        $this->addSql('ALTER TABLE transaction DROP FOREIGN KEY FK_723705D156B22253');
        $this->addSql('ALTER TABLE transaction DROP FOREIGN KEY FK_723705D14105B733');
        $this->addSql('DROP TABLE compte');
        $this->addSql('DROP TABLE demande_service');
        $this->addSql('DROP TABLE service');
        $this->addSql('DROP TABLE transaction');
    }
}
