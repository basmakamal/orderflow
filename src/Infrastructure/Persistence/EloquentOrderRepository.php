<?php

declare(strict_types=1);

namespace Orderflow\Infrastructure\Persistence;

use Orderflow\Domain\Order\Exception\OrderNotFound;
use Orderflow\Domain\Order\Order;
use Orderflow\Domain\Order\OrderId;
use Orderflow\Domain\Order\OrderLine;
use Orderflow\Domain\Order\OrderRepository;
use Orderflow\Domain\Order\OrderStatus;
use Orderflow\Domain\Order\ShippingAddress;
use Orderflow\Domain\Shared\Money;
use Orderflow\Infrastructure\Persistence\Eloquent\OrderRecord;

final class EloquentOrderRepository implements OrderRepository
{
    public function get(OrderId $id): Order
    {
        $record = OrderRecord::with('lines')->find($id->value);

        if ($record === null) {
            throw OrderNotFound::withId($id);
        }

        return Order::reconstitute(
            $id,
            $record->customer_email,
            (string) $record->user_id,
            new ShippingAddress($record->address_line1, $record->address_city, $record->address_country),
            array_values($record->lines->map(
                fn ($line): OrderLine => new OrderLine(
                    $line->sku,
                    $line->quantity,
                    Money::fromMinorUnits($line->unit_price, $record->currency),
                ),
            )->all()),
            OrderStatus::from($record->status),
            \DateTimeImmutable::createFromInterface($record->placed_at),
            $record->payment_reference,
            $record->tracking_number,
            $record->cancellation_reason,
        );
    }

    public function save(Order $order): void
    {
        $isNew = OrderRecord::whereKey($order->id->value)->doesntExist();

        $record = OrderRecord::updateOrCreate(
            ['id' => $order->id->value],
            [
                'user_id' => (int) $order->placedBy,
                'customer_email' => $order->customerEmail,
                'status' => $order->status()->value,
                'address_line1' => $order->shipTo->line1,
                'address_city' => $order->shipTo->city,
                'address_country' => $order->shipTo->country,
                'currency' => $order->total()->currency,
                'payment_reference' => $order->paymentReference(),
                'tracking_number' => $order->trackingNumber(),
                'cancellation_reason' => $order->cancellationReason(),
                'placed_at' => $order->placedAt,
            ],
        );

        if ($isNew) {
            foreach ($order->lines() as $line) {
                $record->lines()->create([
                    'sku' => $line->sku,
                    'quantity' => $line->quantity,
                    'unit_price' => $line->unitPrice->amount,
                ]);
            }
        }
    }
}
