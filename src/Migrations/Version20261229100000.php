<?php

declare(strict_types=1);

namespace GoldenMarket\SyliusPuckEditorPlugin\Migrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

/** Blocks a template calls by their code (MySQL / MariaDB). */
final class Version20261229100000 extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'Create the Puck block tables';
    }

    public function up(Schema $schema): void
    {
        $this->addSql('CREATE TABLE golden_market_puck_block (id INT AUTO_INCREMENT NOT NULL, code VARCHAR(191) NOT NULL, name VARCHAR(255) NOT NULL, enabled TINYINT NOT NULL, UNIQUE INDEX UNIQ_13E3D01977153098 (code), PRIMARY KEY (id)) DEFAULT CHARACTER SET UTF8');
        $this->addSql('CREATE TABLE golden_market_puck_block_channels (block_id INT NOT NULL, channel_id INT NOT NULL, INDEX IDX_6CA0E95FE9ED820C (block_id), INDEX IDX_6CA0E95F72F5A1AA (channel_id), PRIMARY KEY (block_id, channel_id)) DEFAULT CHARACTER SET UTF8');
        $this->addSql('CREATE TABLE golden_market_puck_block_content (id INT AUTO_INCREMENT NOT NULL, locale VARCHAR(12) NOT NULL, content JSON DEFAULT NULL, draft_content JSON DEFAULT NULL, draft_version INT DEFAULT 0 NOT NULL, block_id INT NOT NULL, INDEX IDX_F52A7CEFE9ED820C (block_id), UNIQUE INDEX uniq_golden_market_puck_block_locale (block_id, locale), PRIMARY KEY (id)) DEFAULT CHARACTER SET UTF8');
        $this->addSql('ALTER TABLE golden_market_puck_block_channels ADD CONSTRAINT FK_6CA0E95FE9ED820C FOREIGN KEY (block_id) REFERENCES golden_market_puck_block (id) ON DELETE CASCADE');
        $this->addSql('ALTER TABLE golden_market_puck_block_channels ADD CONSTRAINT FK_6CA0E95F72F5A1AA FOREIGN KEY (channel_id) REFERENCES sylius_channel (id) ON DELETE CASCADE');
        $this->addSql('ALTER TABLE golden_market_puck_block_content ADD CONSTRAINT FK_F52A7CEFE9ED820C FOREIGN KEY (block_id) REFERENCES golden_market_puck_block (id) ON DELETE CASCADE');
    }

    public function down(Schema $schema): void
    {
        $this->addSql('DROP TABLE golden_market_puck_block_channels');
        $this->addSql('DROP TABLE golden_market_puck_block_content');
        $this->addSql('DROP TABLE golden_market_puck_block');
    }
}
