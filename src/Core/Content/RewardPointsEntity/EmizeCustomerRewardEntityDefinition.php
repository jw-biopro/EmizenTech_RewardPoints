<?php declare(strict_types=1);

namespace EmizenTech_RewardPoints\Core\Content\RewardPointsEntity;

use Shopware\Core\Framework\DataAbstractionLayer\EntityDefinition;
use Shopware\Core\Framework\DataAbstractionLayer\FieldCollection;
use Shopware\Core\Framework\DataAbstractionLayer\Field\BoolField;
use Shopware\Core\Framework\DataAbstractionLayer\Field\Flag\PrimaryKey;
use Shopware\Core\Framework\DataAbstractionLayer\Field\Flag\Required;
use Shopware\Core\Framework\DataAbstractionLayer\Field\IdField;
use Shopware\Core\Framework\DataAbstractionLayer\Field\StringField;
use Shopware\Core\Framework\DataAbstractionLayer\Field\IntField;
use Shopware\Core\Framework\DataAbstractionLayer\Field\Flag\ApiAware;
use Shopware\Core\Framework\DataAbstractionLayer\Field\Flag\Inherited;
use Shopware\Core\Framework\DataAbstractionLayer\Field\FkField;
use Shopware\Core\Framework\DataAbstractionLayer\Field\PriceField;
use Shopware\Core\Framework\DataAbstractionLayer\Field\DateField;
use Shopware\Core\Framework\DataAbstractionLayer\Field\Flag\WriteProtected;
use Shopware\Core\Framework\DataAbstractionLayer\Field\ManyToManyAssociationField;
use Shopware\Core\Framework\DataAbstractionLayer\Field\ManyToOneAssociationField;
use Shopware\Core\Framework\DataAbstractionLayer\Field\OneToOneAssociationField;
use Shopware\Core\System\SalesChannel\SalesChannelDefinition;
use Shopware\Core\Checkout\Customer\CustomerDefinition;
use Shopware\Core\Checkout\Order\OrderDefinition;

class EmizeCustomerRewardEntityDefinition extends EntityDefinition
{
    public const ENTITY_NAME = 'emize_customer_earn_rewards_points';

    public function getEntityName(): string
    {
        return self::ENTITY_NAME;
    }

    public function getCollectionClass(): string
    {
        return EmizeCustomerRewardCollection::class;
    }

    public function getEntityClass(): string
    {
        return EmizeCustomerRewardEntity::class;
    }

    protected function defineFields(): FieldCollection
    {
        return new FieldCollection([
            (new IdField('id', 'id'))->addFlags(new ApiAware(), new PrimaryKey(), new Required()),
            (new StringField('reward_rules', 'rewardRules')),
            (new FkField('customer_id', 'customerId', self::class))->addFlags(new ApiAware()),
            (new FkField('sales_channel_id', 'salesChannelId', self::class))->addFlags(new ApiAware()),
            (new IntField('points', 'points')),
            (new IntField('is_status', 'isStatus')),
            (new StringField('comment', 'comment')),
            (new IntField('is_approve', 'isApprove')),
            (new IdField('order_id', 'orderId')),
            (new DateField('created_at', 'createdAt'))->addFlags(new ApiAware(), new WriteProtected()),
            (new OneToOneAssociationField('sales_channel', 'sales_channel_id', 'id', SalesChannelDefinition::class, false))->addFlags(new ApiAware()),
            (new OneToOneAssociationField('customer', 'customer_id', 'id', CustomerDefinition::class, false))->addFlags(new ApiAware()),
            (new OneToOneAssociationField('order', 'order_id', 'id', OrderDefinition::class, false))->addFlags(new ApiAware()),
        ]);
    }
}


