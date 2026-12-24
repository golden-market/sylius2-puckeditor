<?php

declare(strict_types=1);

namespace GoldenMarket\SyliusPuckEditorPlugin\Migrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

/** Puck pages (MySQL / MariaDB). */
final class Version20261224160000 extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'Create the Puck page tables';
    }

    public function up(Schema $schema): void
    {
        $this->addSql('CREATE TABLE golden_market_puck_page (id INT AUTO_INCREMENT NOT NULL, code VARCHAR(191) NOT NULL, enabled TINYINT NOT NULL, position INT NOT NULL, created_at DATETIME NOT NULL, updated_at DATETIME DEFAULT NULL, parent_id INT DEFAULT NULL, UNIQUE INDEX UNIQ_53501C2F77153098 (code), INDEX IDX_53501C2F727ACA70 (parent_id), PRIMARY KEY (id)) DEFAULT CHARACTER SET UTF8');
        $this->addSql('CREATE TABLE golden_market_puck_page_channels (page_id INT NOT NULL, channel_id INT NOT NULL, INDEX IDX_2475D2EC4663E4 (page_id), INDEX IDX_2475D2E72F5A1AA (channel_id), PRIMARY KEY (page_id, channel_id)) DEFAULT CHARACTER SET UTF8');
        $this->addSql('CREATE TABLE golden_market_puck_page_translation (id INT AUTO_INCREMENT NOT NULL, name VARCHAR(255) NOT NULL, slug VARCHAR(191) NOT NULL, meta_description VARCHAR(255) DEFAULT NULL, meta_keywords VARCHAR(255) DEFAULT NULL, content JSON DEFAULT NULL, locale VARCHAR(255) NOT NULL, translatable_id INT NOT NULL, INDEX IDX_D6561EEF2C2AC5D3 (translatable_id), UNIQUE INDEX uniq_golden_market_puck_page_slug (slug, locale), UNIQUE INDEX golden_market_puck_page_translation_uniq_trans (translatable_id, locale), PRIMARY KEY (id)) DEFAULT CHARACTER SET UTF8');
        $this->addSql('ALTER TABLE golden_market_puck_page ADD CONSTRAINT FK_53501C2F727ACA70 FOREIGN KEY (parent_id) REFERENCES golden_market_puck_page (id) ON DELETE SET NULL');
        $this->addSql('ALTER TABLE golden_market_puck_page_channels ADD CONSTRAINT FK_2475D2EC4663E4 FOREIGN KEY (page_id) REFERENCES golden_market_puck_page (id) ON DELETE CASCADE');
        $this->addSql('ALTER TABLE golden_market_puck_page_channels ADD CONSTRAINT FK_2475D2E72F5A1AA FOREIGN KEY (channel_id) REFERENCES sylius_channel (id) ON DELETE CASCADE');
        $this->addSql('ALTER TABLE golden_market_puck_page_translation ADD CONSTRAINT FK_D6561EEF2C2AC5D3 FOREIGN KEY (translatable_id) REFERENCES golden_market_puck_page (id) ON DELETE CASCADE');
    }

    public function down(Schema $schema): void
    {
        $this->addSql('ALTER TABLE golden_market_puck_page DROP FOREIGN KEY FK_53501C2F727ACA70');
        $this->addSql('DROP TABLE golden_market_puck_page_channels');
        $this->addSql('DROP TABLE golden_market_puck_page_translation');
        $this->addSql('DROP TABLE golden_market_puck_page');
    }
}
