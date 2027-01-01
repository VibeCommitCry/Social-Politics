<?php

declare(strict_types=1);

namespace App\Tests\Support;

use Doctrine\DBAL\Connection;

trait TruncatesTables
{
    private function truncateAllTables(Connection $connection): void
    {
        $connection->executeStatement('SET FOREIGN_KEY_CHECKS = 0');

        foreach ($connection->createSchemaManager()->listTableNames() as $table) {
            if ($table !== 'doctrine_migration_versions') {
                $connection->executeStatement(sprintf('TRUNCATE TABLE `%s`', $table));
            }
        }

        $connection->executeStatement('SET FOREIGN_KEY_CHECKS = 1');
    }
}
