<?php declare(strict_types=1);

namespace EmizenTech_RewardPoints\Migration;

use Doctrine\DBAL\Connection;
use Shopware\Core\Framework\Migration\MigrationStep;

class Migration1642681363BpCustomerExtension extends MigrationStep
{
    public function getCreationTimestamp(): int
    {
        return 1642681363;
    }

    public function update(Connection $connection): void
    {
        $sql = <<<SQL
        
        ALTER TABLE `bioprophyl_customer`
            ADD `reward_points` INT NOT NULL DEFAULT 0;

        SQL;
        $connection->executeStatement($sql);
    }

    public function updateDestructive(Connection $connection): void
    {
        // implement update destructive
    }

    private function executeMigration(): void
    {
    }
}