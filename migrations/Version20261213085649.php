<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

/**
 * Auto-generated Migration: Please modify to your needs!
 */
final class Version20261213085649 extends AbstractMigration
{
    public function getDescription(): string
    {
        return '';
    }

    public function up(Schema $schema): void
    {
        // this up() migration is auto-generated, please modify it to your needs
        $this->addSql('DROP INDEX UNIQ_CFF652608CDE5729 ON compte');
        $this->addSql('CREATE UNIQUE INDEX UNIQ_CFF65260BFB7B5B6 ON compte (rib)');
    }

    public function down(Schema $schema): void
    {
        // this down() migration is auto-generated, please modify it to your needs
        $this->addSql('DROP INDEX UNIQ_CFF65260BFB7B5B6 ON compte');
        $this->addSql('CREATE UNIQUE INDEX UNIQ_CFF652608CDE5729 ON compte (type)');
    }
}
