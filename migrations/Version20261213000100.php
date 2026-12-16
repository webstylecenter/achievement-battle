<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

final class Version20261213000100 extends AbstractMigration
{
    public function up(Schema $schema): void
    {
        $this->addSql('CREATE TABLE game (
            id INT NOT NULL PRIMARY KEY, name VARCHAR(255) NOT NULL,
            ignored BOOLEAN NOT NULL DEFAULT 0, missing BOOLEAN DEFAULT NULL,
            cover VARCHAR(255) DEFAULT NULL
        )');
        $this->addSql("INSERT INTO game (id,name,ignored) VALUES (1454400,'Cookie Clicker',1)");
        $this->addSql('CREATE TABLE battle_record (
            record_id VARCHAR(190) PRIMARY KEY, payload LONGTEXT NOT NULL, modified BIGINT NOT NULL
        )');
        $this->addSql('CREATE TABLE battle_unlock (
            fingerprint CHAR(64) PRIMARY KEY, player VARCHAR(64) NOT NULL, platform VARCHAR(24) NOT NULL,
            game_id VARCHAR(190) NOT NULL, achievement VARCHAR(512) NOT NULL, earned BIGINT NOT NULL
        )');
        $this->addSql('CREATE INDEX unlock_time ON battle_unlock (player, earned)');
        $this->addSql('CREATE INDEX unlock_game ON battle_unlock (player, platform, game_id)');
        $this->addSql('CREATE TABLE push_subscription (id CHAR(64) PRIMARY KEY, payload TEXT NOT NULL)');
    }

    public function down(Schema $schema): void
    {
        $this->throwIrreversibleMigrationException('Restore the pre-migration backup to retain battle history.');
    }
}
