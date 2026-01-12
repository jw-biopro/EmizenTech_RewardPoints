<?php declare(strict_types=1);

namespace EmizenTech_RewardPoints\Core\Checkout\Order\Api;


use OpenApi\Annotations as OA;
use Shopware\Core\Framework\Context;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\Routing\Annotation\Route;
use Symfony\Component\HttpFoundation\JsonResponse;
use Shopware\Core\Framework\Routing\Annotation\Since;
use Shopware\Core\Framework\Routing\Annotation\RouteScope;
use Shopware\Core\Checkout\Order\Api\OrderActionController;
use Shopware\Core\Checkout\Order\SalesChannel\OrderService;
use Shopware\Core\System\StateMachine\StateMachineDefinition;
use Shopware\Core\Framework\Api\Converter\ApiVersionConverter;
use Shopware\Core\Checkout\Cart\Exception\OrderNotFoundException;
use Shopware\Core\Framework\DataAbstractionLayer\Search\Criteria;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Shopware\Core\Framework\DataAbstractionLayer\EntityRepository;
use Shopware\Core\Content\MailTemplate\Subscriber\MailSendSubscriber;
use Shopware\Core\Content\MailTemplate\Subscriber\MailSendSubscriberConfig;
use Shopware\Core\Framework\DataAbstractionLayer\Search\Filter\EqualsFilter;

/**
 * @RouteScope(scopes={"api"})
 */
#[Route(defaults: ['_routeScope' => ['api']])]
class OrderActionsController extends AbstractController
{
	/**
     * @var OrderService
     */
    private $orderService;

    /**
     * @var StateMachineDefinition
     */
    private $stateMachineDefinition;

    private $emizeCustomerEarnRewardsPointsRepository;


    public function __construct(
        OrderService $orderService,
        StateMachineDefinition $stateMachineDefinition,
        EntityRepository $emizeCustomerEarnRewardsPointsRepository)
    {
        $this->orderService = $orderService;
        $this->stateMachineDefinition = $stateMachineDefinition;
        $this->emizeCustomerEarnRewardsPointsRepository = $emizeCustomerEarnRewardsPointsRepository;
    }

    /**
     * @Since("6.1.0.0")
     * @OA\Post(
     *     path="/_action/order/{orderId}/state/{transition}",
     *     summary="Transition an order to a new state",
     *     description="Changes the order state and informs the customer via email if configured.",
     *     operationId="orderStateTransition",
     *     tags={"Admin API", "Order Management"},
     *     @OA\RequestBody(
     *         required=false,
     *         @OA\JsonContent(
     *             @OA\Property(
     *                 property="sendMail",
     *                 description="Controls if a mail should be sent to the customer.",
     *                 @OA\Schema(type="boolean", default=true)
     *             ),
     *             @OA\Property(
     *                 property="documentIds",
     *                 description="A list of document identifiers that should be attached",
     *                 type="array",
     *                 @OA\Items(type="string", pattern="^[0-9a-f]{32}$")
     *             ),
     *             @OA\Property(
     *                 property="mediaIds",
     *                 description="A list of media identifiers that should be attached",
     *                 type="array",
     *                 @OA\Items(type="string", pattern="^[0-9a-f]{32}$")
     *             ),
     *             @OA\Property(
     *                 property="stateFieldName",
     *                 description="This is the state column within the order database table. There should be no need to change it from the default.",
     *                 type="string",
     *                 default="stateId"
     *             )
     *         )
     *     ),
     *     @OA\Parameter(
     *         name="orderId",
     *         description="Identifier of the order.",
     *         @OA\Schema(type="string", pattern="^[0-9a-f]{32}$"),
     *         in="path",
     *         required=true
     *     ),
     *     @OA\Parameter(
     *         name="transition",
     *         description="The `action_name` of the `state_machine_transition`. For example `process` if the order state should change from open to in progress.

Note: If you choose a transition that is not available, you will get an error that lists possible transitions for the current state.",
     *         @OA\Schema(type="string"),
     *         in="path",
     *         required=true
     *     ),
     *     @OA\Response(
     *         response="200",
     *         description="Todo: Use ref of `state_machine_transition` here"
     *     )
     * )
     * @Route("/api/_action/order/{orderId}/state/{transition}", name="api.action.order.state_machine.order.transition_state", methods={"POST"})
     *
     * @throws OrderNotFoundException
     */

     #[Route(path: '/api/_action/order/{orderId}/state/{transition}', name: 'api.action.order.state_machine.order.transition_state', methods: ['POST'])]
     public function orderStateTransition(
        string $orderId,
        string $transition,
        Request $request,
        Context $context
     ): JsonResponse {


        $documentIds = $request->request->all('documentIds');
        $mediaIds = $request->request->all('mediaIds');

        $context->addExtension(
            MailSendSubscriberConfig::MAIL_CONFIG_EXTENSION,
            new MailSendSubscriberConfig(
                $request->request->get('sendMail', true) === false,
                $documentIds,
                $mediaIds
            )
        );

        if($orderId && $transition == 'complete'){
            $this->UpdateOrderRewardPoints($transition,$orderId);
        }

        $toPlace = $this->orderService->orderStateTransition(
            $orderId,
            $transition,
            $request->request,
            $context
        );

        // $response = $this->apiVersionConverter->convertEntity(
        //     $this->stateMachineDefinition,
        //     $toPlace
        // );

        $response = $toPlace->jsonSerialize();

        return new JsonResponse($response);
     }

     /**
     * @Since("6.1.0.0")
     * @OA\Post(
     *     path="/_action/order_transaction/{orderTransactionId}/state/{transition}",
     *     summary="Transition an order transaction to a new state",
     *     description="Changes the order transaction state and informs the customer via email if configured.",
     *     operationId="orderTransactionStateTransition",
     *     tags={"Admin API", "Order Management"},
     *     @OA\RequestBody(
     *         required=false,
     *         @OA\JsonContent(
     *             @OA\Property(
     *                 property="sendMail",
     *                 description="Controls if a mail should be sent to the customer.",
     *                 @OA\Schema(type="boolean", default=true)
     *             ),
     *             @OA\Property(
     *                 property="documentIds",
     *                 description="A list of document identifiers that should be attached",
     *                 type="array",
     *                 @OA\Items(type="string", pattern="^[0-9a-f]{32}$")
     *             ),
     *             @OA\Property(
     *                 property="mediaIds",
     *                 description="A list of media identifiers that should be attached",
     *                 type="array",
     *                 @OA\Items(type="string", pattern="^[0-9a-f]{32}$")
     *             ),
     *             @OA\Property(
     *                 property="stateFieldName",
     *                 description="This is the state column within the order transaction database table. There should be no need to change it from the default.",
     *                 type="string",
     *                 default="stateId"
     *             )
     *         )
     *     ),
     *     @OA\Parameter(
     *         name="orderTransactionId",
     *         description="Identifier of the order transaction.",
     *         @OA\Schema(type="string", pattern="^[0-9a-f]{32}$"),
     *         in="path",
     *         required=true
     *     ),
     *     @OA\Parameter(
     *         name="transition",
     *         description="The `action_name` of the `state_machine_transition`. For example `process` if the order state should change from open to in progress.

Note: If you choose a transition that is not available, you will get an error that lists possible transitions for the current state.",
     *         @OA\Schema(type="string"),
     *         in="path",
     *         required=true
     *     ),
     *     @OA\Response(
     *         response="200",
     *         description="Returns information about the transition that was made. `#/components/schemas/StateMachineTransition`"
     *     )
     * )
     * @Route("/api/_action/order_transaction/{orderTransactionId}/state/{transition}", name="api.action.order.state_machine.order_transaction.transition_state", methods={"POST"})
     *
     * @throws OrderNotFoundException
     */

    #[Route(path: '/api/_action/order_transaction/{orderTransactionId}/state/{transition}', name: 'api.action.order.state_machine.order_transaction.transition_state', methods: ['POST'])]
    public function orderTransactionStateTransition(
        string $orderTransactionId,
        string $transition,
        Request $request,
        Context $context
    ): JsonResponse {
        $documentIds = $request->request->all('documentIds');
        $mediaIds = $request->request->all('mediaIds');

        $context->addExtension(
            MailSendSubscriberConfig::MAIL_CONFIG_EXTENSION,
            new MailSendSubscriberConfig(
                $request->request->get('sendMail', true) === false,
                $documentIds,
                $mediaIds
            )
        );

        $toPlace = $this->orderService->orderTransactionStateTransition(
            $orderTransactionId,
            $transition,
            $request->request,
            $context
        );

        // $response = $this->apiVersionConverter->convertEntity(
        //     $this->stateMachineDefinition,
        //     $toPlace
        // );

        $response = $toPlace->jsonSerialize();

        return new JsonResponse($response);
    }

    /**
     * @Since("6.1.0.0")
     * @OA\Post(
     *     path="/_action/order_delivery/{orderDeliveryId}/state/{transition}",
     *     summary="Transition an order delivery to a new state",
     *     description="Changes the order delivery state and informs the customer via email if configured.",
     *     operationId="orderDeliveryStateTransition",
     *     tags={"Admin API", "Order Management"},
     *     @OA\RequestBody(
     *         required=false,
     *         @OA\JsonContent(
     *             @OA\Property(
     *                 property="sendMail",
     *                 description="Controls if a mail should be send to the customer.",
     *                 @OA\Schema(type="boolean", default=true)
     *             ),
     *             @OA\Property(
     *                 property="documentIds",
     *                 description="A list of document identifiers that should be attached",
     *                 type="array",
     *                 @OA\Items(type="string", pattern="^[0-9a-f]{32}$")
     *             ),
     *             @OA\Property(
     *                 property="mediaIds",
     *                 description="A list of media identifiers that should be attached",
     *                 type="array",
     *                 @OA\Items(type="string", pattern="^[0-9a-f]{32}$")
     *             ),
     *             @OA\Property(
     *                 property="stateFieldName",
     *                 description="This is the state column within the order delivery database table. There should be no need to change it from the default.",
     *                 type="string",
     *                 default="stateId"
     *             )
     *         )
     *     ),
     *     @OA\Parameter(
     *         name="orderDeliveryId",
     *         description="Identifier of the order delivery.",
     *         @OA\Schema(type="string", pattern="^[0-9a-f]{32}$"),
     *         in="path",
     *         required=true
     *     ),
     *     @OA\Parameter(
     *         name="transition",
     *         description="The `action_name` of the `state_machine_transition`. For example `process` if the order state should change from open to in progress.

Note: If you choose a transition which is not possible, you will get an error that lists possible transition for the actual state.",
     *         @OA\Schema(type="string"),
     *         in="path",
     *         required=true
     *     ),
     *     @OA\Response(
     *         response="200",
     *         description="Todo: Use ref of `state_machine_transition` here"
     *     )
     * )
     * @Route("/api/_action/order_delivery/{orderDeliveryId}/state/{transition}", name="api.action.order.state_machine.order_delivery.transition_state", methods={"POST"})
     *
     * @throws OrderNotFoundException
     */

     #[Route(path: '/api/_action/order_delivery/{orderDeliveryId}/state/{transition}', name: 'api.action.order.state_machine.order_delivery.transition_state', methods: ['POST'])]
     public function orderDeliveryStateTransition(
        string $orderDeliveryId,
        string $transition,
        Request $request,
        Context $context
     ): JsonResponse {
        $documentIds = $request->request->all('documentIds');
        $mediaIds = $request->request->all('mediaIds');

        $context->addExtension(
            MailSendSubscriberConfig::MAIL_CONFIG_EXTENSION,
            new MailSendSubscriberConfig(
                $request->request->get('sendMail', true) === false,
                $documentIds,
                $mediaIds
            )
        );

        $toPlace = $this->orderService->orderDeliveryStateTransition(
            $orderDeliveryId,
            $transition,
            $request->request,
            $context
        );

        // $response = $this->apiVersionConverter->convertEntity(
        //     $this->stateMachineDefinition,
        //     $toPlace
        // );

        $response = $toPlace->jsonSerialize();

        return new JsonResponse($response);
    }

    public function UpdateOrderRewardPoints($transition,$orderId){
        $context = Context::createDefaultContext();
        $criteria = new Criteria();
        $criteria->addFilter(new EqualsFilter('orderId',$orderId));
        $criteria->addFilter(new EqualsFilter('rewardRules','#OrderComplete'));
        $rewardPointId = $this->emizeCustomerEarnRewardsPointsRepository->searchIds($criteria, $context)->firstId();

        if($rewardPointId){
            $this->emizeCustomerEarnRewardsPointsRepository->update([
                [
                    'id' => $rewardPointId,
                    'isApprove' => 1
                ]
            ], $context);
        }
    }
}