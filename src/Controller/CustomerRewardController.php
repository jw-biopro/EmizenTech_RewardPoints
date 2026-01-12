<?php declare(strict_types=1);

namespace EmizenTech_RewardPoints\Controller;

use Shopware\Core\Defaults;
use Shopware\Core\Framework\Context;
use Shopware\Core\Checkout\Cart\Cart;
use Shopware\Core\Framework\Uuid\Uuid;
use Shopware\Core\Checkout\Cart\Error\Error;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Annotation\Route;
use EmizenTech_RewardPoints\Service\RewardHandler;
use Shopware\Core\Checkout\Cart\LineItem\LineItem;
use Shopware\Core\Checkout\Cart\Rule\LineItemRule;
use Shopware\Core\Checkout\Customer\CustomerEntity;
use Shopware\Core\Checkout\Cart\LineItemFactoryRegistry;
use Shopware\Storefront\Controller\StorefrontController;
use Shopware\Storefront\Page\GenericPageLoaderInterface;
use Shopware\Core\Checkout\Cart\SalesChannel\CartService;
use Shopware\Core\Framework\Routing\Annotation\RouteScope;
use Shopware\Core\System\SalesChannel\SalesChannelContext;
use Shopware\Core\System\SystemConfig\SystemConfigService;
use Shopware\Core\Checkout\Cart\LineItem\LineItemCollection;
use Shopware\Core\Framework\Routing\Annotation\LoginRequired;
use Shopware\Core\Checkout\Cart\Price\AbsolutePriceCalculator;
use Shopware\Core\Checkout\Cart\Price\PercentagePriceCalculator;
use Shopware\Core\Framework\DataAbstractionLayer\Search\Criteria;
use Shopware\Core\Framework\DataAbstractionLayer\EntityRepository;
use Shopware\Core\Checkout\Cart\Price\Struct\AbsolutePriceDefinition;
use Shopware\Core\Checkout\Cart\Order\Transformer\CustomerTransformer;
use Shopware\Core\Checkout\Cart\Exception\CustomerNotLoggedInException;
use Shopware\Core\Checkout\Cart\Price\Struct\PercentagePriceDefinition;
use Shopware\Core\Framework\DataAbstractionLayer\EntityRepositoryInterface;

use Shopware\Core\Framework\DataAbstractionLayer\Search\Filter\EqualsFilter;
use Shopware\Core\Framework\DataAbstractionLayer\Search\Sorting\FieldSorting;
use Shopware\Core\Framework\DataAbstractionLayer\Search\Aggregation\Metric\SumAggregation;
use Shopware\Core\Framework\DataAbstractionLayer\Search\Aggregation\Bucket\FilterAggregation; 

#[Route(defaults: ["_routeScope" => ["storefront"]])]
class CustomerRewardController extends StorefrontController
{	
	/**
     * @var emizeCustomerEarnRewardsPointsRepository
     */

      /**
     * @var GenericPageLoaderInterface
     */
     private $genericLoader;

     private $emizeCustomerEarnRewardsPointsRepository;
     
     private $bpCustomerRepo;

     /**
     * @var SystemConfigService
     */
     private $systemConfigService;

    /**
     * @var CartService
     */
     private $cartService;

     private LineItemFactoryRegistry $factory;

     private AbsolutePriceCalculator $calculator;

	public function __construct(
        EntityRepository $emizeCustomerEarnRewardsPointsRepository,
        EntityRepository $bpCustomerRepo,
        GenericPageLoaderInterface $genericLoader,
        SystemConfigService $systemConfigService,
        CartService $cartService,
        LineItemFactoryRegistry $factory,
        AbsolutePriceCalculator $calculator
	)
	{
        $this->emizeCustomerEarnRewardsPointsRepository = $emizeCustomerEarnRewardsPointsRepository;
        $this->bpCustomerRepo = $bpCustomerRepo;
        $this->genericLoader = $genericLoader;
        $this->systemConfigService = $systemConfigService;
        $this->cartService = $cartService;
        $this->factory = $factory;
        $this->calculator = $calculator;
     }

     #[Route(path: "/customer/reward/list", name: "frontend.customer.reward.list", defaults: ['_loginRequired' => true], methods: ["GET"])]
     public function customerRewardList(Request $request, SalesChannelContext $context, CustomerEntity $customer): Response 
     {	

          $limit = (int) $request->get('limit', 10);
          $page = (int) $request->get('p', 1);
          $offset = $limit * ($page - 1);
     	$customerId = $customer->getId();
     	$page = $this->genericLoader->load($request, $context);
   		$context = Context::createDefaultContext();
     	if(isset($customerId) && $customerId){
	     	$criteria = new Criteria();
               $criteria->setLimit($limit);
               $criteria->setOffset($offset);
	     	$criteria->addSorting(new FieldSorting('createdAt', FieldSorting::DESCENDING));
		     $criteria->addFilter(new EqualsFilter('customerId', $customerId));
		    	// get customer reward points
               $getTotalCount = $this->getRewardTotalCount($customerId);
		     $data = $this->emizeCustomerEarnRewardsPointsRepository->search($criteria, $context);
               $data->getCriteria()->setLimit(10);
		     $page->rewardData = $data;
               $page->rewardTotal = $getTotalCount;
		     $page->total = $getTotalCount;
               $page->rewardCriteria = $data->getCriteria();
               $page->customerId = $customerId;
               $page->sumRewards = $this->sumRewardPoints($customerId);
		     return $this->renderStorefront('@Storefront/storefront/page/account/reward-points/index.html.twig', ['page' => $page]);
     	}
     	return $this->redirectToRoute('frontend.account.register.page');
     }

     /* ger customer reward totalls */
     public function getRewardTotalCount($customerId){
          $context = Context::createDefaultContext();
          $criteria = new Criteria();
          $criteria->addFilter(new EqualsFilter('customerId', $customerId));
          // get customer total reward points
          $total = $this->emizeCustomerEarnRewardsPointsRepository->search($criteria, $context)->getTotal();

          return $total;
     }

     #[Route(path: "/customer/ajexreward/list", name: "frontend.customer.ajexreward.list", defaults: ['_loginRequired' => true, 'XmlHttpRequest' => true], methods: ["POST"])]
     public function getAjexCustomerRewardPointList(Request $request, SalesChannelContext $context): Response
     {
          $limit = (int) $request->get('limit', 10);
          $page = (int) $request->get('p', 1);
          $offset = $limit * ($page - 1);

          $customerId = $request->get('customerId');

          $page = $this->genericLoader->load($request, $context);
          $context = Context::createDefaultContext();
          if(isset($customerId) && $customerId){
               $criteria = new Criteria();
               $criteria->setLimit($limit);
               $criteria->setOffset($offset);
               $criteria->addSorting(new FieldSorting('createdAt', FieldSorting::DESCENDING));
               $criteria->addFilter(new EqualsFilter('customerId', $customerId));
               // get customer reward points
               $getTotalCount = $this->getRewardTotalCount($customerId);
               $data = $this->emizeCustomerEarnRewardsPointsRepository->search($criteria, $context);
               
               $data->getCriteria()->setLimit(10);
               $page->rewardData = $data;
               $page->rewardTotal = $getTotalCount;
               $page->total = $getTotalCount;
               $page->rewardCriteria = $data->getCriteria();
               $page->customerId = $customerId;

               return $this->renderStorefront('@Storefront/storefront/page/account/reward-points/index.html.twig', ['page' => $page]);
          }
     }

     /* get total reward points */
     public function sumRewardPoints($customerId){ 
          $context = Context::createDefaultContext();
          $criteria = new Criteria();
          $criteria->addFilter(new EqualsFilter('customerId', $customerId));

          $result = $this->bpCustomerRepo->search($criteria, $context);

          return $result->first()->getRewardPoints();
     }

     #[Route(path: "/customer/rewards/add", name: "frontend.customer.rewards.add", defaults: ['_loginRequired' => true, 'XmlHttpRequest' => true], methods: ["POST"])]
     public function customerRewardApply(Cart $cart,Request $request, SalesChannelContext $context, Cart $toCalculate): Response 
     {
          try {
               $requestPoints = (int) $request->request->get('code');
               if ($requestPoints === '' || $requestPoints == 0 ) {
                     throw new \InvalidArgumentException('Points is required');
               }
               $customerRewards = 0;
               $emizentechSystemConfig  = $this->systemConfigService->get('EmizenTech_RewardPoints.config');
               // check plugin allow and configuration settings.
               if(isset($emizentechSystemConfig) && isset($emizentechSystemConfig['active']) && $emizentechSystemConfig['active'] == 1 ){
                    /* get customer id and get current customer available reward points */
                    if($context->getCustomer()){
                         $customerId = $context->getCustomer()->getId();
                         $customerTotalRewards = $this->sumRewardPoints($customerId); 
                    }
                    /* check customer reward points quantity */
                    if($requestPoints <= $customerTotalRewards){
                         if($requestPoints){
                              $products = $cart->getLineItems()->filterType(LineItem::PRODUCT_LINE_ITEM_TYPE);
     
                              if ($products->count() === 0) {
                                   /* when cart now found products */
                                  $this->addFlash(self::DANGER, $this->trans('error.addToReedimtionCartEmptyError')); 
                              }
                              
                              $oldlineItems = $cart->getLineItems()->filterFlatByType(RewardHandler::REWARD_LINE_ITEM_TYPE);

                              $randomHex = Uuid::randomHex(); 
                              if(isset($oldlineItems) && !empty($oldlineItems) && isset($oldlineItems[0])){
                                   /* remove current discount */
                                   $cart->remove($oldlineItems[0]->getId());
                              }
                              
                              $label = 'Discount from '.$requestPoints.' reward points';
                              $description = "reward points use".$requestPoints;

                              $discountLineItem = $this->createDiscount($randomHex,$description,$label); 
                              
                              // calculate discount amount for use spending rate 
                              $calAmount = ($requestPoints / $emizentechSystemConfig['pointsspendingrate']);

                              $carTotalPrice = $cart->getPrice()->getTotalPrice();

                              if( $carTotalPrice > $calAmount ){
                                   $amount = -abs($calAmount);
                                   $definition = new AbsolutePriceDefinition(
                                     $amount,
                                     new LineItemRule(LineItemRule::OPERATOR_EQ, $products->getKeys())
                                   );
                                   $discountLineItem->setPriceDefinition($definition);
                                   // calculate discount price
                                   $discountLineItem->setPrice(
                                     $this->calculator->calculate($definition->getPrice(), $products->getPrices(), $context)
                                   );
                                   $cart = $this->cartService->add($cart, $discountLineItem, $context);
                              }
                              else{
                                   $this->addFlash(self::DANGER, $this->trans('error.cartAmoutMinError'));
                              }  
                         }
                         else{
                              /* error not empty rewards points */
                              $this->addFlash(self::DANGER, $this->trans('error.addToRequestPointEmptyError'));
                         }
                    }
                    else{
                         /* error reward points less than request points */
                         $this->addFlash(self::DANGER, $this->trans('error.addToRewardPointExistError'));
                    }
               }
               else{
                /* return error message for reward points not active. */
                $this->addFlash(self::DANGER, $this->trans('error.addToRewardCofigActiveError'));
               }
          } catch (\Exception $exception) {
              $this->addFlash(self::DANGER, $this->trans('error.message-default'));
          }
          return $this->createActionResponse($request);
     }
     
     /* create discount lineItem */
     public function createDiscount(string $name,string $description,string $label): LineItem
     {
        $discountLineItem = new LineItem($name,RewardHandler::REWARD_LINE_ITEM_TYPE, null, 1);
        $discountLineItem->setLabel($label);
        $discountLineItem->setGood(false);
        $discountLineItem->setStackable(true);
        $discountLineItem->setRemovable(true);
        $discountLineItem->setReferencedId($name); 
        $discountLineItem->setDescription($description); 
        return $discountLineItem;
     }

}