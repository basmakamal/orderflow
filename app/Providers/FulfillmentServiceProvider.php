<?php

namespace App\Providers;

use Illuminate\Contracts\Events\Dispatcher;
use Illuminate\Support\ServiceProvider;
use Orderflow\Application\Dashboard\Dashboard;
use Orderflow\Application\Inventory\CommitStockForOrder;
use Orderflow\Application\Inventory\Query\ListStockLevels;
use Orderflow\Application\Inventory\ReleaseStockForOrder;
use Orderflow\Application\Inventory\ReserveStockForOrder;
use Orderflow\Application\Notification\CustomerNotifier;
use Orderflow\Application\Notification\NotifyOwnerOfOrderStatus;
use Orderflow\Application\Order\CompleteOrder;
use Orderflow\Application\Order\MarkOrderShipped;
use Orderflow\Application\Order\Query\ListMyOrders;
use Orderflow\Application\Order\Timeline\OrderStatusLog;
use Orderflow\Application\Order\Timeline\RecordOrderStatusChange;
use Orderflow\Application\Port\Clock;
use Orderflow\Application\Port\EventBus;
use Orderflow\Application\Port\TransactionBoundary;
use Orderflow\Application\Shipping\PrepareShipmentForOrder;
use Orderflow\Domain\Inventory\StockRepository;
use Orderflow\Domain\Order\Event\OrderCancelled;
use Orderflow\Domain\Order\Event\OrderCompleted;
use Orderflow\Domain\Order\Event\OrderConfirmed;
use Orderflow\Domain\Order\Event\OrderPaid;
use Orderflow\Domain\Order\Event\OrderPlaced;
use Orderflow\Domain\Order\Event\OrderShipped;
use Orderflow\Domain\Order\OrderRepository;
use Orderflow\Domain\Shipping\Event\ShipmentDelivered;
use Orderflow\Domain\Shipping\Event\ShipmentDispatched;
use Orderflow\Domain\Shipping\ShipmentRepository;
use Orderflow\Infrastructure\Bus\LaravelEventBus;
use Orderflow\Infrastructure\Notifications\LaravelCustomerNotifier;
use Orderflow\Infrastructure\Persistence\DbTransactionBoundary;
use Orderflow\Infrastructure\Persistence\EloquentDashboard;
use Orderflow\Infrastructure\Persistence\EloquentOrderList;
use Orderflow\Infrastructure\Persistence\EloquentOrderRepository;
use Orderflow\Infrastructure\Persistence\EloquentOrderStatusLog;
use Orderflow\Infrastructure\Persistence\EloquentShipmentRepository;
use Orderflow\Infrastructure\Persistence\EloquentStockLevels;
use Orderflow\Infrastructure\Persistence\EloquentStockRepository;
use Orderflow\Infrastructure\Time\SystemClock;

class FulfillmentServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->bind(OrderRepository::class, EloquentOrderRepository::class);
        $this->app->bind(StockRepository::class, EloquentStockRepository::class);
        $this->app->bind(ShipmentRepository::class, EloquentShipmentRepository::class);
        $this->app->bind(ListMyOrders::class, EloquentOrderList::class);
        $this->app->bind(OrderStatusLog::class, EloquentOrderStatusLog::class);
        $this->app->bind(ListStockLevels::class, EloquentStockLevels::class);
        $this->app->bind(Dashboard::class, EloquentDashboard::class);
        $this->app->bind(EventBus::class, LaravelEventBus::class);
        $this->app->bind(Clock::class, SystemClock::class);
        $this->app->bind(TransactionBoundary::class, DbTransactionBoundary::class);
        $this->app->bind(CustomerNotifier::class, LaravelCustomerNotifier::class);
    }

    public function boot(Dispatcher $events): void
    {
        // The timeline recorder must be registered before the process
        // managers: events dispatch depth-first, so a later subscriber
        // would see the cascade (confirmed, cancelled...) logged before
        // the event that caused it.
        foreach ([
            OrderPlaced::class,
            OrderConfirmed::class,
            OrderPaid::class,
            OrderShipped::class,
            OrderCompleted::class,
            OrderCancelled::class,
        ] as $event) {
            $events->listen($event, RecordOrderStatusChange::class);
        }

        $events->listen(OrderPlaced::class, ReserveStockForOrder::class);
        $events->listen(OrderPaid::class, PrepareShipmentForOrder::class);
        $events->listen(OrderCancelled::class, ReleaseStockForOrder::class);
        $events->listen(ShipmentDispatched::class, MarkOrderShipped::class);
        $events->listen(ShipmentDispatched::class, CommitStockForOrder::class);
        $events->listen(ShipmentDelivered::class, CompleteOrder::class);

        $events->listen(OrderShipped::class, NotifyOwnerOfOrderStatus::class);
        $events->listen(OrderCancelled::class, NotifyOwnerOfOrderStatus::class);
    }
}
