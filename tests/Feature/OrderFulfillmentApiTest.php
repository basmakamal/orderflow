<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Orderflow\Infrastructure\Persistence\Eloquent\StockItemRecord;
use Tests\TestCase;

final class OrderFulfillmentApiTest extends TestCase
{
    use RefreshDatabase;

    public function test_anonymous_requests_are_rejected(): void
    {
        $this->getJson('/api/orders/00000000-0000-4000-8000-000000000000')
            ->assertUnauthorized();

        $this->postJson('/api/orders', $this->payload(quantity: 1))
            ->assertUnauthorized();
    }

    public function test_full_lifecycle_over_http(): void
    {
        $user = $this->signIn();
        StockItemRecord::create(['sku' => 'KB-100', 'on_hand' => 10, 'reserved' => 0]);

        $orderId = $this->postJson('/api/orders', $this->payload(quantity: 2))
            ->assertCreated()
            ->json('id');

        $this->assertDatabaseHas('orders', ['id' => $orderId, 'user_id' => $user->id]);

        $this->getJson("/api/orders/{$orderId}")
            ->assertOk()
            ->assertJsonPath('status', 'confirmed')
            ->assertJsonPath('totalAmount', 6000);

        $this->assertDatabaseHas('stock_items', ['sku' => 'KB-100', 'reserved' => 2, 'on_hand' => 10]);

        $this->postJson("/api/orders/{$orderId}/pay", ['payment_reference' => 'PAY-123'])
            ->assertOk();

        $shipmentId = $this->getJson("/api/orders/{$orderId}/shipment")
            ->assertOk()
            ->assertJsonPath('status', 'preparing')
            ->assertJsonPath('city', 'Riyadh')
            ->json('id');

        $this->postJson("/api/shipments/{$shipmentId}/dispatch", ['tracking_number' => 'TRACK-9'])
            ->assertOk();

        $this->getJson("/api/orders/{$orderId}")
            ->assertJsonPath('status', 'shipped')
            ->assertJsonPath('trackingNumber', 'TRACK-9');

        $this->assertDatabaseHas('stock_items', ['sku' => 'KB-100', 'reserved' => 0, 'on_hand' => 8]);

        $this->postJson("/api/shipments/{$shipmentId}/deliver")
            ->assertOk();

        $this->getJson("/api/orders/{$orderId}")
            ->assertJsonPath('status', 'completed');
    }

    public function test_insufficient_stock_cancels_the_order_automatically(): void
    {
        $this->signIn();
        StockItemRecord::create(['sku' => 'KB-100', 'on_hand' => 1, 'reserved' => 0]);

        $orderId = $this->postJson('/api/orders', $this->payload(quantity: 5))
            ->assertCreated()
            ->json('id');

        $this->getJson("/api/orders/{$orderId}")
            ->assertJsonPath('status', 'cancelled');

        $this->assertDatabaseHas('stock_items', ['sku' => 'KB-100', 'reserved' => 0, 'on_hand' => 1]);
    }

    public function test_cancelling_a_confirmed_order_returns_its_reservation(): void
    {
        $this->signIn();
        StockItemRecord::create(['sku' => 'KB-100', 'on_hand' => 10, 'reserved' => 0]);

        $orderId = $this->postJson('/api/orders', $this->payload(quantity: 4))->json('id');

        $this->assertDatabaseHas('stock_items', ['sku' => 'KB-100', 'reserved' => 4]);

        $this->postJson("/api/orders/{$orderId}/cancel", ['reason' => 'changed my mind'])
            ->assertOk();

        $this->getJson("/api/orders/{$orderId}")
            ->assertJsonPath('status', 'cancelled')
            ->assertJsonPath('cancellationReason', 'changed my mind');

        $this->assertDatabaseHas('stock_items', ['sku' => 'KB-100', 'reserved' => 0, 'on_hand' => 10]);
    }

    public function test_rejects_invalid_payloads(): void
    {
        $this->signIn();
        $this->postJson('/api/orders', ['customer_email' => 'nope'])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['customer_email', 'address.line1', 'currency', 'lines']);
    }

    public function test_unknown_order_returns_404(): void
    {
        $this->signIn();
        $this->getJson('/api/orders/00000000-0000-4000-8000-000000000000')
            ->assertNotFound();
    }

    public function test_illegal_state_transition_returns_422(): void
    {
        $this->signIn();
        StockItemRecord::create(['sku' => 'KB-100', 'on_hand' => 10, 'reserved' => 0]);

        $orderId = $this->postJson('/api/orders', $this->payload(quantity: 1))->json('id');

        $this->postJson("/api/orders/{$orderId}/pay", ['payment_reference' => 'PAY-1'])->assertOk();
        $this->postJson("/api/orders/{$orderId}/pay", ['payment_reference' => 'PAY-2'])
            ->assertUnprocessable();
    }

    public function test_orders_are_invisible_to_other_users(): void
    {
        $this->signIn();
        StockItemRecord::create(['sku' => 'KB-100', 'on_hand' => 10, 'reserved' => 0]);

        $orderId = $this->postJson('/api/orders', $this->payload(quantity: 1))->json('id');

        app('auth')->forgetGuards();
        $this->signIn();

        $this->getJson("/api/orders/{$orderId}")->assertForbidden();
        $this->getJson("/api/orders/{$orderId}/shipment")->assertForbidden();
        $this->postJson("/api/orders/{$orderId}/pay", ['payment_reference' => 'PAY-1'])->assertForbidden();
        $this->postJson("/api/orders/{$orderId}/cancel", ['reason' => 'not mine'])->assertForbidden();

        $this->assertDatabaseHas('orders', ['id' => $orderId, 'status' => 'confirmed']);
    }

    private function signIn(): User
    {
        $user = User::factory()->create();

        Sanctum::actingAs($user);

        return $user;
    }

    private function payload(int $quantity): array
    {
        return [
            'customer_email' => 'customer@example.com',
            'address' => [
                'line1' => 'King Fahd Rd',
                'city' => 'Riyadh',
                'country' => 'SA',
            ],
            'currency' => 'SAR',
            'lines' => [
                ['sku' => 'KB-100', 'quantity' => $quantity, 'unit_price' => 3000],
            ],
        ];
    }
}
