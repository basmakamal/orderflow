<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Orderflow\Infrastructure\Persistence\Eloquent\StockItemRecord;
use Tests\TestCase;

final class NotificationsTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        StockItemRecord::create(['sku' => 'KB-100', 'on_hand' => 50, 'reserved' => 0]);
    }

    public function test_shipping_an_order_lands_in_the_owners_feed(): void
    {
        Sanctum::actingAs(User::factory()->create());

        $orderId = $this->placeOrder();
        $this->postJson("/api/orders/{$orderId}/pay", ['payment_reference' => 'PAY-1'])->assertOk();

        $shipmentId = $this->getJson("/api/orders/{$orderId}/shipment")->json('id');
        $this->postJson("/api/shipments/{$shipmentId}/dispatch", ['tracking_number' => 'TRACK-3'])->assertOk();

        $this->getJson('/api/notifications')
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.kind', 'order_shipped')
            ->assertJsonPath('data.0.data.order_id', $orderId)
            ->assertJsonPath('data.0.data.tracking_number', 'TRACK-3')
            ->assertJsonPath('data.0.read_at', null);
    }

    public function test_cancellation_notifies_with_the_reason(): void
    {
        Sanctum::actingAs(User::factory()->create());

        $orderId = $this->placeOrder();
        $this->postJson("/api/orders/{$orderId}/cancel", ['reason' => 'duplicate order'])->assertOk();

        $this->getJson('/api/notifications')
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.kind', 'order_cancelled')
            ->assertJsonPath('data.0.data.reason', 'duplicate order');
    }

    public function test_the_feed_is_private(): void
    {
        Sanctum::actingAs(User::factory()->create());
        $orderId = $this->placeOrder();
        $this->postJson("/api/orders/{$orderId}/cancel", ['reason' => 'test'])->assertOk();

        app('auth')->forgetGuards();
        Sanctum::actingAs(User::factory()->create());

        $this->getJson('/api/notifications')
            ->assertOk()
            ->assertJsonCount(0, 'data');
    }

    public function test_notifications_can_be_marked_as_read(): void
    {
        Sanctum::actingAs(User::factory()->create());
        $orderId = $this->placeOrder();
        $this->postJson("/api/orders/{$orderId}/cancel", ['reason' => 'test'])->assertOk();

        $notificationId = $this->getJson('/api/notifications')->json('data.0.id');

        $this->postJson("/api/notifications/{$notificationId}/read")->assertOk();

        $readAt = $this->getJson('/api/notifications')->json('data.0.read_at');

        self::assertNotNull($readAt);
    }

    public function test_cannot_mark_someone_elses_notification(): void
    {
        Sanctum::actingAs(User::factory()->create());
        $orderId = $this->placeOrder();
        $this->postJson("/api/orders/{$orderId}/cancel", ['reason' => 'test'])->assertOk();

        $notificationId = $this->getJson('/api/notifications')->json('data.0.id');

        app('auth')->forgetGuards();
        Sanctum::actingAs(User::factory()->create());

        $this->postJson("/api/notifications/{$notificationId}/read")->assertNotFound();
    }

    private function placeOrder(): string
    {
        return $this->postJson('/api/orders', [
            'customer_email' => 'customer@example.com',
            'address' => ['line1' => 'King Fahd Rd', 'city' => 'Riyadh', 'country' => 'SA'],
            'currency' => 'SAR',
            'lines' => [['sku' => 'KB-100', 'quantity' => 1, 'unit_price' => 3000]],
        ])->assertCreated()->json('id');
    }
}
