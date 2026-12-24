<?php

declare(strict_types=1);

namespace GoldenMarket\SyliusPuckEditorPlugin\Migrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

/** Alternative texts of the image library (MySQL / MariaDB). */
final class Version20261224200000 extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'Add alternative texts to the Puck image library';
    }

    public function up(Schema $schema): void
    {
        $this->addSql('CREATE TABLE golden_market_puck_media_alt (id INT AUTO_INCREMENT NOT NULL, url_hash VARCHAR(64) NOT NULL, locale VARCHAR(12) NOT NULL, alt VARCHAR(255) NOT NULL, UNIQUE INDEX UNIQ_PUCK_MEDIA_ALT (url_hash, locale), PRIMARY KEY (id)) DEFAULT CHARACTER SET UTF8');
    }

    public function down(Schema $schema): void
    {
        $this->addSql('DROP TABLE golden_market_puck_media_alt');
    }
}
