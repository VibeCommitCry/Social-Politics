<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

final class Version20270101210905 extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'Remember how far each sync got';
    }

    public function up(Schema $schema): void
    {
        $this->addSql('CREATE TABLE sync_cursor (name VARCHAR(50) NOT NULL, position VARCHAR(20) NOT NULL, PRIMARY KEY (name)) DEFAULT CHARACTER SET utf8mb4');
    }

    public function down(Schema $schema): void
    {
        $this->addSql('DROP TABLE sync_cursor');
    }
}
