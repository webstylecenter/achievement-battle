<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Platforms\SQLitePlatform;
use Doctrine\DBAL\Schema\Schema;
use Doctrine\DBAL\Types\Types;
use Doctrine\Migrations\AbstractMigration;

final class Version20261213000200 extends AbstractMigration
{
    public function up(Schema $schema): void
    {
        if (!$this->connection->getDatabasePlatform() instanceof SQLitePlatform) {
            return;
        }
        $keys = ['battle_unlock' => 'fingerprint', 'battle_record' => 'record_id', 'push_subscription' => 'id'];
        foreach ($keys as $table => $id) {
            $schema->getTable($table)->getColumn($id)->setNotnull(true);
        }
        $schema->getTable('battle_record')->modifyColumn('payload', [
            'type' => \Doctrine\DBAL\Types\Type::getType(Types::TEXT),
        ]);
    }

    public function down(Schema $schema): void
    {
        $this->throwIrreversibleMigrationException('Keep the non-null primary keys when rolling back.');
    }
}
