<?php

declare(strict_types=1);

namespace GoldenMarket\SyliusPuckEditorPlugin\Migrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

/** Drafts and published versions (MySQL / MariaDB). */
final class Version20261224180000 extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'Add drafts and revisions to Puck pages';
    }

    public function up(Schema $schema): void
    {
        $this->addSql('ALTER TABLE golden_market_puck_page_translation ADD draft_content JSON DEFAULT NULL, ADD draft_version INT DEFAULT 0 NOT NULL');
        $this->addSql('CREATE TABLE golden_market_puck_page_revision (id INT AUTO_INCREMENT NOT NULL, translation_id INT NOT NULL, content JSON NOT NULL, author VARCHAR(180) DEFAULT NULL, created_at DATETIME NOT NULL, INDEX IDX_9C30AA549CAA2B25 (translation_id), PRIMARY KEY (id)) DEFAULT CHARACTER SET UTF8');
        $this->addSql('ALTER TABLE golden_market_puck_page_revision ADD CONSTRAINT FK_PUCK_REVISION_TRANSLATION FOREIGN KEY (translation_id) REFERENCES golden_market_puck_page_translation (id) ON DELETE CASCADE');
    }

    public function down(Schema $schema): void
    {
        $this->addSql('DROP TABLE golden_market_puck_page_revision');
        $this->addSql('ALTER TABLE golden_market_puck_page_translation DROP draft_content, DROP draft_version');
    }
}
