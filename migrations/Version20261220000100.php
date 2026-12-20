<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Platforms\SQLitePlatform;
use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

final class Version20261220000100 extends AbstractMigration
{
    public function up(Schema $schema): void
    {
        // Avoid rebuilding both SQLite tables just to change indexes.
        if ($this->connection->getDatabasePlatform() instanceof SQLitePlatform) {
            $this->addSql('DROP INDEX unlock_time');
            $this->addSql('CREATE INDEX unlock_time ON battle_unlock (player, platform, earned, game_id)');
            $this->addSql('CREATE INDEX game_name_id ON game (name, id)');

            return;
        }
        $unlocks = $schema->getTable('battle_unlock');
        $unlocks->dropIndex('unlock_time');
        $unlocks->addIndex(['player', 'platform', 'earned', 'game_id'], 'unlock_time');
        $schema->getTable('game')->addIndex(['name', 'id'], 'game_name_id');
    }

    public function down(Schema $schema): void
    {
        if ($this->connection->getDatabasePlatform() instanceof SQLitePlatform) {
            $this->addSql('DROP INDEX unlock_time');
            $this->addSql('CREATE INDEX unlock_time ON battle_unlock (player, earned)');
            $this->addSql('DROP INDEX game_name_id');

            return;
        }
        $unlocks = $schema->getTable('battle_unlock');
        $unlocks->dropIndex('unlock_time');
        $unlocks->addIndex(['player', 'earned'], 'unlock_time');
        $schema->getTable('game')->dropIndex('game_name_id');
    }
}
