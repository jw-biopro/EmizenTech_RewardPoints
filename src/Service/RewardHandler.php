<?php declare(strict_types=1);

namespace EmizenTech_RewardPoints\Service;

use Shopware\Core\Checkout\Cart\LineItem\LineItem;
use Shopware\Core\Checkout\Cart\LineItemFactoryHandler\LineItemFactoryInterface;
use Shopware\Core\System\SalesChannel\SalesChannelContext;

class RewardHandler implements LineItemFactoryInterface
{
    public const REWARD_LINE_ITEM_TYPE = 'reward';

    public function supports(string $type): bool
    {
        return $type === self::REWARD_LINE_ITEM_TYPE;
    }

    public function create(array $data, SalesChannelContext $context): LineItem
    {
        return new LineItem($data['id'], self::REWARD_LINE_ITEM_TYPE, $data['referencedId'] ?? null, 1);
    }

    public function update(LineItem $lineItem, array $data, SalesChannelContext $context): void
    {

        if (isset($data['referencedId'])) {
            $lineItem->setReferencedId($data['referencedId']);
        }
    }
}