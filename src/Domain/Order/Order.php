<?php

declare(strict_types=1);

namespace Orderflow\Domain\Order;

use Orderflow\Domain\Order\Event\OrderCancelled;
use Orderflow\Domain\Order\Event\OrderCompleted;
use Orderflow\Domain\Order\Event\OrderConfirmed;
use Orderflow\Domain\Order\Event\OrderPaid;
use Orderflow\Domain\Order\Event\OrderPlaced;
use Orderflow\Domain\Order\Event\OrderShipped;
use Orderflow\Domain\Order\Exception\UnexpectedOrderState;
use Orderflow\Domain\Shared\Money;
use Orderflow\Domain\Shared\RecordsEvents;

final class Order
{
    use RecordsEvents;

    /**
     * @param  list<OrderLine>  $lines
     */
    private function __construct(
        public readonly OrderId $id,
        public readonly string $customerEmail,
        public readonly string $placedBy,
        public readonly ShippingAddress $shipTo,
        private readonly array $lines,
        private OrderStatus $status,
        public readonly \DateTimeImmutable $placedAt,
        private ?string $paymentReference = null,
        private ?string $trackingNumber = null,
        private ?string $cancellationReason = null,
    ) {}

    /**
     * @param  list<OrderLine>  $lines
     */
    public static function place(
        OrderId $id,
        string $customerEmail,
        string $placedBy,
        ShippingAddress $shipTo,
        array $lines,
        \DateTimeImmutable $now,
    ): self {
        if ($lines === []) {
            throw new \DomainException('An order needs at least one line');
        }

        if (trim($placedBy) === '') {
            throw new \DomainException('An order needs the identity of who placed it');
        }

        if (filter_var($customerEmail, FILTER_VALIDATE_EMAIL) === false) {
            throw new \DomainException('Invalid customer email: "'.$customerEmail.'"');
        }

        $currency = $lines[0]->unitPrice->currency;

        foreach ($lines as $line) {
            if ($line->unitPrice->currency !== $currency) {
                throw new \DomainException('All order lines must share one currency');
            }
        }

        $order = new self($id, $customerEmail, $placedBy, $shipTo, $lines, OrderStatus::Placed, $now);

        $order->recordThat(new OrderPlaced(
            $id->value,
            $order->lineSummaries(),
            $order->total()->amount,
            $currency,
            $now,
        ));

        return $order;
    }

    /**
     * Rehydrate from persistence without recording events.
     *
     * @param  list<OrderLine>  $lines
     */
    public static function reconstitute(
        OrderId $id,
        string $customerEmail,
        string $placedBy,
        ShippingAddress $shipTo,
        array $lines,
        OrderStatus $status,
        \DateTimeImmutable $placedAt,
        ?string $paymentReference,
        ?string $trackingNumber,
        ?string $cancellationReason,
    ): self {
        return new self(
            $id,
            $customerEmail,
            $placedBy,
            $shipTo,
            $lines,
            $status,
            $placedAt,
            $paymentReference,
            $trackingNumber,
            $cancellationReason,
        );
    }

    public function confirm(\DateTimeImmutable $now): void
    {
        $this->moveTo(OrderStatus::Confirmed);
        $this->recordThat(new OrderConfirmed($this->id->value, $now));
    }

    public function markPaid(string $paymentReference, \DateTimeImmutable $now): void
    {
        if (trim($paymentReference) === '') {
            throw new \DomainException('Payment reference cannot be empty');
        }

        $this->moveTo(OrderStatus::Paid);
        $this->paymentReference = $paymentReference;
        $this->recordThat(new OrderPaid($this->id->value, $paymentReference, $now));
    }

    public function markShipped(string $trackingNumber, \DateTimeImmutable $now): void
    {
        if (trim($trackingNumber) === '') {
            throw new \DomainException('Tracking number cannot be empty');
        }

        $this->moveTo(OrderStatus::Shipped);
        $this->trackingNumber = $trackingNumber;
        $this->recordThat(new OrderShipped($this->id->value, $trackingNumber, $now));
    }

    public function complete(\DateTimeImmutable $now): void
    {
        $this->moveTo(OrderStatus::Completed);
        $this->recordThat(new OrderCompleted($this->id->value, $now));
    }

    public function cancel(string $reason, \DateTimeImmutable $now): void
    {
        if (trim($reason) === '') {
            throw new \DomainException('A cancellation needs a reason');
        }

        $stockWasReserved = $this->status === OrderStatus::Confirmed
            || $this->status === OrderStatus::Paid;

        $this->moveTo(OrderStatus::Cancelled);
        $this->cancellationReason = $reason;

        $this->recordThat(new OrderCancelled(
            $this->id->value,
            $reason,
            $this->lineSummaries(),
            $stockWasReserved,
            $now,
        ));
    }

    public function status(): OrderStatus
    {
        return $this->status;
    }

    /**
     * @return list<OrderLine>
     */
    public function lines(): array
    {
        return $this->lines;
    }

    public function total(): Money
    {
        $total = Money::zero($this->lines[0]->unitPrice->currency);

        foreach ($this->lines as $line) {
            $total = $total->add($line->subtotal());
        }

        return $total;
    }

    public function paymentReference(): ?string
    {
        return $this->paymentReference;
    }

    public function trackingNumber(): ?string
    {
        return $this->trackingNumber;
    }

    public function cancellationReason(): ?string
    {
        return $this->cancellationReason;
    }

    private function moveTo(OrderStatus $next): void
    {
        if (! $this->status->canTransitionTo($next)) {
            throw UnexpectedOrderState::transition($this->id, $this->status, $next);
        }

        $this->status = $next;
    }

    /**
     * @return list<array{sku: string, quantity: int}>
     */
    private function lineSummaries(): array
    {
        return array_map(
            static fn (OrderLine $line): array => ['sku' => $line->sku, 'quantity' => $line->quantity],
            $this->lines,
        );
    }
}
