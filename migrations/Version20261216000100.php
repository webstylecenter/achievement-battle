<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\DBAL\Types\Types;
use Doctrine\Migrations\AbstractMigration;

final class Version20261216000100 extends AbstractMigration
{
    public function up(Schema $schema): void
    {
        $schema->getTable('game')->addColumn('checked', Types::BOOLEAN, ['default' => false]);
    }

    public function postUp(Schema $schema): void
    {
        $query = $this->connection->createQueryBuilder();
        $query->update('game')->set('checked', '1')->where($query->expr()->isNotNull('missing'))->executeStatement();
        $query = $this->connection->createQueryBuilder();
        $query->update('game')->set('missing', '0')->where($query->expr()->isNull('missing'))->executeStatement();
    }

    public function down(Schema $schema): void
    {
        $schema->getTable('game')->dropColumn('checked');
    }
}
