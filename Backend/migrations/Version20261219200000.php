<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

final class Version20261219200000 extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'Link activity to its lead committee';
    }

    public function up(Schema $schema): void
    {
        // The API id moves to lead_committee_source_id; lead_committee_id becomes the foreign key.
        $this->addSql('ALTER TABLE activity RENAME COLUMN lead_committee_id TO lead_committee_source_id');
        $this->addSql('ALTER TABLE activity ADD lead_committee_id CHAR(36) DEFAULT NULL');
        $this->addSql('UPDATE activity a INNER JOIN committee c ON c.id = a.lead_committee_source_id SET a.lead_committee_id = c.id');
        $this->addSql('ALTER TABLE activity ADD CONSTRAINT FK_AC74095ABA8B346A FOREIGN KEY (lead_committee_id) REFERENCES committee (id) ON DELETE SET NULL');
        $this->addSql('CREATE INDEX IDX_AC74095ABA8B346A ON activity (lead_committee_id)');
    }

    public function down(Schema $schema): void
    {
        $this->addSql('ALTER TABLE activity DROP FOREIGN KEY FK_AC74095ABA8B346A');
        $this->addSql('DROP INDEX IDX_AC74095ABA8B346A ON activity');
        $this->addSql('ALTER TABLE activity DROP lead_committee_id');
        $this->addSql('ALTER TABLE activity RENAME COLUMN lead_committee_source_id TO lead_committee_id');
    }
}
