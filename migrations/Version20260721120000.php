<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

/**
 * Multi-bot platform: introduces the `bot` config table and scopes users to a
 * bot via a `bot` column (replacing the global telegram_id uniqueness with a
 * per-bot one). Existing users are backfilled to the "sticker" bot so current
 * data survives. The sticker bot's credentials row is seeded separately by the
 * deploy step (app:bot:add) which still has the old env values.
 */
final class Version20260721120000 extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'Add bot config table and per-bot user scoping';
    }

    public function up(Schema $schema): void
    {
        $this->addSql('CREATE TABLE bot (id INT AUTO_INCREMENT NOT NULL, name VARCHAR(32) NOT NULL, token VARCHAR(255) NOT NULL, username VARCHAR(255) NOT NULL, webhook_secret VARCHAR(64) NOT NULL, enabled TINYINT(1) DEFAULT 1 NOT NULL, created_at DATETIME NOT NULL, UNIQUE INDEX UNIQ_BOT_NAME (name), PRIMARY KEY(id)) DEFAULT CHARACTER SET utf8mb4 ENGINE = InnoDB');

        // Add bot column, backfill existing rows to the sticker bot, then enforce NOT NULL.
        $this->addSql('ALTER TABLE `user` ADD bot VARCHAR(32) DEFAULT NULL');
        $this->addSql("UPDATE `user` SET bot = 'sticker'");
        $this->addSql('ALTER TABLE `user` CHANGE bot bot VARCHAR(32) NOT NULL');

        // Replace the global telegram_id uniqueness with per-bot uniqueness.
        $this->addSql('DROP INDEX UNIQ_8D93D649CC0B3066 ON `user`');
        $this->addSql('CREATE UNIQUE INDEX uniq_bot_telegram_id ON `user` (bot, telegram_id)');
    }

    public function down(Schema $schema): void
    {
        $this->addSql('DROP INDEX uniq_bot_telegram_id ON `user`');
        $this->addSql('CREATE UNIQUE INDEX UNIQ_8D93D649CC0B3066 ON `user` (telegram_id)');
        $this->addSql('ALTER TABLE `user` DROP bot');
        $this->addSql('DROP TABLE bot');
    }
}
