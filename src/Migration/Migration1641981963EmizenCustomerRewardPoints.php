<?php declare(strict_types=1);

namespace EmizenTech_RewardPoints\Migration;

use Doctrine\DBAL\Connection;
use Shopware\Core\Framework\Migration\MigrationStep;

class Migration1641981963EmizenCustomerRewardPoints extends MigrationStep
{
    public function getCreationTimestamp(): int
    {
        return 1641981963;
    }

    public function update(Connection $connection): void
    {
        $sql = <<<SQL
        CREATE TABLE IF NOT EXISTS `emize_customer_earn_rewards_points` (
            `id` BINARY(16) NOT NULL,
            `reward_rules` VARCHAR(255) COLLATE utf8mb4_unicode_ci,
            `customer_id` BINARY(16) NOT NULL,
            `sales_channel_id` BINARY(16) NOT NULL,
            `order_id` BINARY(16) NULL,
            `points` INT NOT NULL,
            `is_status` tinyint(1) NOT NULL,
            `is_approve` tinyint(1) NOT NULL,
            `comment` VARCHAR(255) COLLATE utf8mb4_unicode_ci,
            `created_at` DATETIME(3) NOT NULL,
            `updated_at` DATETIME(3),
            PRIMARY KEY (`id`),
            CONSTRAINT `fk.emize_customer_reward_points.customer_id` FOREIGN KEY (`customer_id`)
                REFERENCES `customer` (`id`) ON DELETE RESTRICT ON UPDATE CASCADE,
            CONSTRAINT `fk.emize_customer_reward_points.sales_channel_id` FOREIGN KEY (`sales_channel_id`)
                REFERENCES `sales_channel` (`id`) ON DELETE RESTRICT ON UPDATE CASCADE
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

        SQL;
        $connection->executeStatement($sql);
    }

    public function updateDestructive(Connection $connection): void
    {
        // implement update destructive
    }

    private function executeMigration(): void
    {
        (new Migration1641981963EmizenCustomerRewardPoints())->update($this->connection); 
    }
}