<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

final class Version20261220000100 extends AbstractMigration
{
    public function up(Schema $schema): void
    {
        $unlocks = $schema->getTable('battle_unlock');
        $unlocks->dropIndex('unlock_time');
        $unlocks->addIndex(['player', 'platform', 'earned', 'game_id'], 'unlock_time');
        $schema->getTable('game')->addIndex(['name', 'id'], 'game_name_id');
    }

    public function down(Schema $schema): void
    {
        $unlocks = $schema->getTable('battle_unlock');
        $unlocks->dropIndex('unlock_time');
        $unlocks->addIndex(['player', 'earned'], 'unlock_time');
        $schema->getTable('game')->dropIndex('game_name_id');
    }
}
