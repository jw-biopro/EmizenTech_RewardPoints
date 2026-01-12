<?php declare(strict_types=1);

namespace EmizenTech_RewardPoints\Subscriber;

use Psr\Log\LoggerInterface;
use Doctrine\DBAL\Connection;
use Shopware\Core\Framework\Context;
use Shopware\Core\Framework\Uuid\Uuid;
use Shopware\Core\Checkout\Order\OrderEvents;
use EmizenTech_RewardPoints\Service\RewardHandler;
use Shopware\Core\Checkout\Customer\CustomerEvents;
use Shopware\Core\Content\Newsletter\NewsletterEvents;
use Shopware\Core\System\SystemConfig\SystemConfigService;
use Symfony\Component\EventDispatcher\EventSubscriberInterface;
use Shopware\Storefront\Pagelet\Header\HeaderPageletLoadedEvent;
use Shopware\Core\Framework\DataAbstractionLayer\Search\Criteria;
use Shopware\Core\Framework\DataAbstractionLayer\EntityRepository;
use Shopware\Core\Content\Newsletter\Event\NewsletterRegisterEvent;
use Shopware\Core\Framework\DataAbstractionLayer\Event\EntityWrittenEvent;
use Shopware\Core\Framework\DataAbstractionLayer\Search\Filter\EqualsFilter;


class RewardPointsSubscriber implements EventSubscriberInterface
{  
    public function __construct(
            private SystemConfigService $systemConfigService,
            private EntityRepository $emizeCustomerEarnRewardsPointsRepository,
            private EntityRepository $orderRepository,
            private EntityRepository $customerRepository,
            private EntityRepository $bpCustomerRepository,
            private Connection $connection,
            private LoggerInterface $logger
        ){}

    public static function getSubscribedEvents(): array
    {
        return [
            HeaderPageletLoadedEvent::class => 'onHeaderPageletLoaded',
            CustomerEvents:: CUSTOMER_WRITTEN_EVENT => 'customerWrittenRegistered',
            OrderEvents::ORDER_TRANSACTION_WRITTEN_EVENT => 'onOrderTransactionWritten',
            NewsletterEvents::NEWSLETTER_REGISTER_EVENT => 'onNewsLetterRegister',
        ];
    }

    /* add configuration setting on pageLoad */
    public function onHeaderPageletLoaded(HeaderPageletLoadedEvent $event)
    {

        /* rewardPoints system config data */
        if (!$this->systemConfigService->get('EmizenTech_RewardPoints.config.active')) {
            return;
        }
        $emizentechSystemConfig  = $this->systemConfigService->get('EmizenTech_RewardPoints.config');
        $event->getPagelet()->setExtensions(['emizentechSystemConfig'=>$emizentechSystemConfig]);
    }

    /* add customer registration reward points */
    // SalesChannelContext $salesChannelContext): Response
    public function customerWrittenRegistered(EntityWrittenEvent $event)
    {   
        
        /* rewardPoints system config data */
        if (!$this->systemConfigService->get('EmizenTech_RewardPoints.config.active')) {
            return false;
        }
        $emizentechSystemConfig  = $this->systemConfigService->get('EmizenTech_RewardPoints.config'); 

         // check plugin allow and configuration settings.
        if(isset($emizentechSystemConfig) && isset($emizentechSystemConfig['active']) && $emizentechSystemConfig['active'] == 1 && isset($emizentechSystemConfig['registrationactive']) && $emizentechSystemConfig['registrationactive'] == 1 ){
            // check customerId Exist 
            $getRewardPoints = 0;
            if (is_array($event->getPayloads()))
            {   
                $context = Context::createDefaultContext();
                $points = $emizentechSystemConfig['registrationrewardpoint'];
                $salesChannelId = $event->getContext()->getSource()->getSalesChannelId();
                foreach($event->getPayloads() as $result) {
                    if(isset($result['id']) && $result['id']){
                        /* check exist reward availabel */
                        $checkExist = $this->checkExistReward($result['id'],$context,'#Registration');
                        if(!$checkExist){
                            /* create registration reward points data for customer registrations */
                            $this->emizeCustomerEarnRewardsPointsRepository->create([
                                [
                                    'rewardRules' => '#Registration',
                                    'customerId' => $result['id'],
                                    'salesChannelId' => $salesChannelId,
                                    'points' => intval($points),
                                    'isStatus' =>  1,
                                    'isApprove' =>  1,
                                    'comment' => 'Registration Reward Points'
                                ]
                            ], $context);

                            $this->updateRewardPoints($result['id'], $points);
                        }
                    }
                }
            }
        }    
    }

    /* check reward in emizeCustomerEarnRewardsPointsRepository */
    private function checkExistReward($customerId,$context,$rules)
    {
        $criteria = new Criteria();
        $criteria->addFilter(new EqualsFilter('customerId', $customerId));
        $criteria->addFilter(new EqualsFilter('rewardRules',$rules));
        $data = $this->emizeCustomerEarnRewardsPointsRepository->search($criteria, $context)->first();
        return $data;
    }

    /* add reward points after orders */
    public function onOrderTransactionWritten (EntityWrittenEvent $event)
    {
        /* rewardPoints system config data */
        if (!$this->systemConfigService->get('EmizenTech_RewardPoints.config.active')) {
            return;
        }
        $emizentechSystemConfig  = $this->systemConfigService->get('EmizenTech_RewardPoints.config'); 

        // check plugin allow and configuration settings.
        if(isset($emizentechSystemConfig) && isset($emizentechSystemConfig['active']) && $emizentechSystemConfig['active'] == 1 && isset($emizentechSystemConfig['ordercompletedactive']) && $emizentechSystemConfig['ordercompletedactive'] == 1 ){
            $context = Context::createDefaultContext();
            $configPoints = $emizentechSystemConfig['ordercompletedpoint'];
            foreach($event->getPayloads() as $orders){
                if(!isset($orders['orderId'])){
                    continue;
                }

                if(empty($orders['orderId'])){
                    continue;
                }

                $criteria = new Criteria();
                $criteria->addFilter(new EqualsFilter('orderId',$orders['orderId']));
                $criteria->addAssociation('order');
                $criteria->addAssociation('order.transactions');
                $criteria->addAssociation('order.transactions.stateMachineState');
                $rewardPointsRepo = $this->emizeCustomerEarnRewardsPointsRepository->search($criteria, $context)->first();
                
                if($rewardPointsRepo === Null){
                    $orderRep = $this->getOrder($orders['orderId']);
                    $customerId = $orderRep->getOrderCustomer()->getCustomerId();
                    $salesChanallId = $orderRep->getSalesChannelId();
                    $orderTotalPrice = $orders['amount']->getTotalPrice();
                    $calOrderRewardPoints = intval(($configPoints * $orderTotalPrice)/100);

                    /* create order complete reward points data for customer */
                    $this->emizeCustomerEarnRewardsPointsRepository->create([
                        [
                            'rewardRules' => '#OrderComplete',
                            'customerId' => $customerId,
                            'salesChannelId' => $salesChanallId,
                            'orderId' => $orderRep->getId(),
                            'points' => $calOrderRewardPoints,
                            'isStatus' =>  1,
                            'isApprove' => 0,
                            'comment' => 'Reward Points #Bestellnummer: '.$orderRep->getOrderNumber()
                        ]
                    ], $context);
                } elseif ($rewardPointsRepo->getOrder()->getTransactions()->first()->getStateMachineState()->getTechnicalName() === 'paid' && $rewardPointsRepo->getIsApprove() === 0) {
                    $this->emizeCustomerEarnRewardsPointsRepository->update([
                        [
                            'id' => $rewardPointsRepo->getId(),
                            'isApprove' => 1
                        ]
                    ], $context);

                    $orderRep = $this->getOrder($orders['orderId']);
                    $customerId = $orderRep->getOrderCustomer()->getCustomerId();

                    $orderTotalPrice = $orders['amount']->getTotalPrice();
                    $calOrderRewardPoints = intval(($configPoints * $orderTotalPrice)/100);

                    $this->updateRewardPoints($customerId, $calOrderRewardPoints);
                }

                /* Deduct Reward Points used points(Discount) */
                $rewardDiscount = $this->getRewardDiscountOfOrder($orders['orderId']);
                if(isset($rewardDiscount) && !empty($rewardDiscount) && isset($rewardDiscount[0])){
                    $totalPrice = $rewardDiscount[0]['total_price'];
                    $pointsspendingrate = $emizentechSystemConfig['pointsspendingrate'];
                    $usepoints = $totalPrice * $pointsspendingrate;

                    $usepoints = -abs($usepoints);
                    $this->emizeCustomerEarnRewardsPointsRepository->create([
                        [
                            'rewardRules' => '#RewardPointDiscount',
                            'customerId' => $customerId,
                            'salesChannelId' => $salesChanallId,
                            'orderId' => $orders['orderId'],
                            'points' =>  intval($usepoints),
                            'isStatus' =>  2,
                            'isApprove' =>  1,
                            'comment' => 'Bonuspunkte Rabatt eingelöst in #Bestellnummer: '.$orderRep->getOrderNumber()
                        ]
                    ], $context);

                    $this->updateRewardPoints($customerId, intval($usepoints));
                }
            }
        }
    }

    public function updateRewardPoints($customerId, $rewardPoints) {
        $context = Context::createDefaultContext();
        $criteria = new Criteria();
        $criteria->addFilter(new EqualsFilter('customerId', $customerId));

        try{
            $customer = $this->bpCustomerRepository->search($criteria, $context)->first();
            $totalPoints = $customer->getRewardPoints() + $rewardPoints;

            $this->bpCustomerRepository->update([
                [
                    'id' => $customer->getId(),
                    'rewardPoints' => $totalPoints
                    ]
                ], $context);
            }catch(\Exception $e){
                $this->logger->info("RewardPoints Update", ["error" => $e]);
        }
    }

    /* get order customer id */
    public function getOrder($orderId)
    {
        $context = Context::createDefaultContext();
        //get the ID of the customer, that we want to set
        $criteria = new Criteria();
        $criteria->addFilter(new EqualsFilter('id',$orderId));
        $order = $this->orderRepository->search($criteria, $context)->first();

        return $order;
    }

    /* add rewards point on newsletters */
    public function onNewsLetterRegister(NewsletterRegisterEvent $event)
    {   
        /* rewardPoints system config data */
        if (!$this->systemConfigService->get('EmizenTech_RewardPoints.config.active')) {
            return;
        }
        $emizentechSystemConfig  = $this->systemConfigService->get('EmizenTech_RewardPoints.config'); 
        // check plugin allow and configuration settings.
        if(isset($emizentechSystemConfig) && isset($emizentechSystemConfig['active']) && $emizentechSystemConfig['active'] == 1 && isset($emizentechSystemConfig['newslettersubscriptionactive']) && $emizentechSystemConfig['newslettersubscriptionactive'] == 1 ){
            $points = $emizentechSystemConfig['newslettersubscriptionpoint']; 
            $email = $event->getNewsletterRecipient()->getEmail();
            $salesChanallId = $event->getSalesChannelId();
            $context = Context::createDefaultContext();

            $customerId = $this->getCustomerIdByEmail($email,$context);
            if($customerId){
                $checkExist = $this->checkExistReward($customerId,$context,'#Newsletter');
                if(!$checkExist){
                    /* create registration reward points data for customer registrations */
                    $this->emizeCustomerEarnRewardsPointsRepository->create([
                        [
                            'rewardRules' => '#Newsletter',
                            'customerId' => $customerId,
                            'salesChannelId' => $salesChanallId,
                            'points' => intval($points),
                            'isStatus' =>  1,
                            'isApprove' =>  1,
                            'comment' => 'Newsletter Reward Points'
                        ]
                    ], $context);

                    $this->updateRewardPoints($customerId, $points);
                }
            }
        }
    }

    /* get customer-Id using email */
    public function getCustomerIdByEmail($email,$context)
    {   
        $customerId = '';
        //get the ID of the customer, that we want to set
        $criteria = new Criteria();
        $criteria->addFilter(new EqualsFilter('email',$email));
        $customer = $this->customerRepository->search($criteria, $context)->first();
        if($customer){
            $customerId = $customer->getId();
        }
        return $customerId;
    }

    /* get Order discount details */
    private function getRewardDiscountOfOrder(string $orderId): array
    {   
        $query = $this->connection->createQueryBuilder();
        $query->select('type','total_price');
        $query->from('order_line_item');
        $query->andWhere('type = :type');
        $query->andWhere('order_id = :id');
        $query->setParameter('id', Uuid::fromHexToBytes($orderId));
        $query->setParameter('type', RewardHandler::REWARD_LINE_ITEM_TYPE);
        $query->setFirstResult(0);
        return $query->execute()->fetchAll(\PDO::FETCH_ASSOC);
    }
}