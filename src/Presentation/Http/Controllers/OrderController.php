<?php

declare(strict_types=1);

namespace Orderflow\Presentation\Http\Controllers;

use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Orderflow\Application\Order\CancelOrder;
use Orderflow\Application\Order\CancelOrderHandler;
use Orderflow\Application\Order\ConfirmOrderPayment;
use Orderflow\Application\Order\ConfirmOrderPaymentHandler;
use Orderflow\Application\Order\PlaceOrder;
use Orderflow\Application\Order\PlaceOrderHandler;
use Orderflow\Application\Order\Query\GetOrderDetails;
use Orderflow\Application\Order\Query\GetOrderTimeline;
use Orderflow\Application\Order\Query\ListMyOrders;
use Orderflow\Application\Order\Query\OrderSummary;
use Orderflow\Application\Order\Timeline\TimelineEntry;
use Orderflow\Application\Shipping\Query\GetShipmentForOrder;
use Orderflow\Presentation\Http\Requests\CancelOrderRequest;
use Orderflow\Presentation\Http\Requests\ListOrdersRequest;
use Orderflow\Presentation\Http\Requests\PayOrderRequest;
use Orderflow\Presentation\Http\Requests\PlaceOrderRequest;

final class OrderController
{
    public function index(ListOrdersRequest $request, ListMyOrders $query): JsonResponse
    {
        $page = $query(
            $this->actingUserId($request),
            $request->has('status') ? $request->string('status')->value() : null,
            max(1, $request->integer('page', 1)),
            min(50, max(1, $request->integer('per_page', 15))),
        );

        return new JsonResponse([
            'data' => array_map(
                static fn (OrderSummary $summary): array => $summary->toArray(),
                $page->items,
            ),
            'meta' => [
                'total' => $page->total,
                'page' => $page->page,
                'per_page' => $page->perPage,
            ],
        ]);
    }

    public function store(PlaceOrderRequest $request, PlaceOrderHandler $handler): JsonResponse
    {
        $orderId = $handler(new PlaceOrder(
            $this->actingUserId($request),
            $request->string('customer_email')->value(),
            $request->string('address.line1')->value(),
            $request->string('address.city')->value(),
            $request->string('address.country')->upper()->value(),
            $request->string('currency')->upper()->value(),
            array_values(array_map(
                static fn (array $line): array => [
                    'sku' => (string) $line['sku'],
                    'quantity' => (int) $line['quantity'],
                    'unit_price' => (int) $line['unit_price'],
                ],
                $request->validated('lines'),
            )),
        ));

        return new JsonResponse(['id' => $orderId], 201);
    }

    public function show(string $orderId, Request $request, GetOrderDetails $query): JsonResponse
    {
        return new JsonResponse((array) $query($orderId, $this->actingUserId($request)));
    }

    public function timeline(string $orderId, Request $request, GetOrderTimeline $query): JsonResponse
    {
        return new JsonResponse([
            'data' => array_map(
                static fn (TimelineEntry $entry): array => $entry->toArray(),
                $query($orderId, $this->actingUserId($request)),
            ),
        ]);
    }

    public function shipment(string $orderId, Request $request, GetShipmentForOrder $query): JsonResponse
    {
        return new JsonResponse((array) $query($orderId, $this->actingUserId($request)));
    }

    public function pay(string $orderId, PayOrderRequest $request, ConfirmOrderPaymentHandler $handler): JsonResponse
    {
        $handler(new ConfirmOrderPayment(
            $orderId,
            $request->string('payment_reference')->value(),
            $this->actingUserId($request),
        ));

        return new JsonResponse(['status' => 'paid']);
    }

    public function cancel(string $orderId, CancelOrderRequest $request, CancelOrderHandler $handler): JsonResponse
    {
        $handler(new CancelOrder(
            $orderId,
            $request->string('reason')->value(),
            $this->actingUserId($request),
        ));

        return new JsonResponse(['status' => 'cancelled']);
    }

    private function actingUserId(Request $request): string
    {
        $user = $request->user();

        abort_if($user === null, 401);

        return (string) $user->getAuthIdentifier();
    }
}
