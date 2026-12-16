<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

final class Version20261216000200 extends AbstractMigration
{
    public function up(Schema $schema): void
    {
        if ($this->connection->getDatabasePlatform() instanceof \Doctrine\DBAL\Platforms\SQLitePlatform) {
            $schema->getTable('game')->getColumn('id')->setColumnDefinition('INT NOT NULL')->setComment('Steam App ID');
        }
        $schema->getTable('game')->modifyColumn('missing', ['default' => false, 'notnull' => true]);
    }

    public function down(Schema $schema): void
    {
        $schema->getTable('game')->modifyColumn('missing', ['default' => null, 'notnull' => false]);
    }
}
