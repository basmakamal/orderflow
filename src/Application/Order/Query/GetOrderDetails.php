<?php

declare(strict_types=1);

namespace Orderflow\Application\Order\Query;

use Orderflow\Application\Order\Exception\OrderAccessDenied;
use Orderflow\Domain\Order\OrderId;
use Orderflow\Domain\Order\OrderLine;
use Orderflow\Domain\Order\OrderRepository;

final class GetOrderDetails
{
    public function __construct(
        private readonly OrderRepository $orders,
    ) {}

    public function __invoke(string $orderId, string $actingUserId): OrderDetails
    {
        $order = $this->orders->get(OrderId::fromString($orderId));

        if ($order->placedBy !== $actingUserId) {
            throw OrderAccessDenied::forOrder($orderId);
        }

        return new OrderDetails(
            $order->id->value,
            $order->customerEmail,
            $order->status()->value,
            array_map(
                static fn (OrderLine $line): array => [
                    'sku' => $line->sku,
                    'quantity' => $line->quantity,
                    'unit_price' => $line->unitPrice->amount,
                    'subtotal' => $line->subtotal()->amount,
                ],
                $order->lines(),
            ),
            $order->total()->amount,
            $order->total()->currency,
            $order->placedAt->format(\DateTimeInterface::ATOM),
            $order->paymentReference(),
            $order->trackingNumber(),
            $order->cancellationReason(),
        );
    }
}
