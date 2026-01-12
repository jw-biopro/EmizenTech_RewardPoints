<?php declare(strict_types=1);

namespace EmizenTech_RewardPoints\Core\Content\RewardPointsEntity;

use Shopware\Core\Checkout\Order\OrderEntity;
use Shopware\Core\Framework\DataAbstractionLayer\Entity;
use Shopware\Core\Framework\DataAbstractionLayer\EntityIdTrait;

class EmizeCustomerRewardEntity extends Entity
{
    use EntityIdTrait;

    protected ?string $rewardRules;
    protected string $comment;
    protected $points;
    protected $isStatus;
    protected $isApprove;
    /**
     * @var OrderEntity|null
     */
    protected $order;


    public function getrewardRules(): ?string
    {
        return $this->rewardRules;
    }

    public function setrewardRules(?string $rewardRules): void
    {
        $this->rewardRules = $rewardRules;
    }

    public function getComment(): ?string
    {
        return $this->comment;
    }

    public function setComment(?string $comment): void
    {
        $this->comment = $comment;
    }

    public function getPoints(): ?int
    {
        return $this->points;
    }

    public function setPoints(?int $points): void
    {
        $this->points = $points;
    }

    public function getIsStatus(): ?int
    {
        return $this->isStatus;
    }

    public function setIsStatus(?int $isStatus): void
    {
        $this->isStatus = $isStatus;
    }

    public function getIsApprove(): ?int
    {
        return $this->isApprove;
    }

    public function setIsApprove(?int $isApprove): void
    {
        $this->isApprove = $isApprove;
    }
    
    public function getOrder(): ?OrderEntity
    {
        return $this->order;
    }

    public function setOrder(OrderEntity $order): void
    {
        $this->order = $order;
    }
}