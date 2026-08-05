<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Orderflow\Infrastructure\Persistence\Eloquent\StockItemRecord;
use Tests\TestCase;

final class OrderTimelineTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        StockItemRecord::create(['sku' => 'KB-100', 'on_hand' => 50, 'reserved' => 0]);
    }

    public function test_the_timeline_follows_the_order_through_its_lifecycle(): void
    {
        Sanctum::actingAs(User::factory()->create());

        $orderId = $this->placeOrder();

        $this->getJson("/api/orders/{$orderId}/timeline")
            ->assertOk()
            ->assertJsonPath('data.0.status', 'placed')
            ->assertJsonPath('data.1.status', 'confirmed')
            ->assertJsonCount(2, 'data');

        $this->postJson("/api/orders/{$orderId}/pay", ['payment_reference' => 'PAY-55'])->assertOk();

        $shipmentId = $this->getJson("/api/orders/{$orderId}/shipment")->json('id');
        $this->postJson("/api/shipments/{$shipmentId}/dispatch", ['tracking_number' => 'TRACK-77'])->assertOk();
        $this->postJson("/api/shipments/{$shipmentId}/deliver")->assertOk();

        $response = $this->getJson("/api/orders/{$orderId}/timeline")->assertOk();

        $response->assertJsonCount(5, 'data');

        self::assertSame(
            ['placed', 'confirmed', 'paid', 'shipped', 'completed'],
            array_column($response->json('data'), 'status'),
        );
        self::assertSame('PAY-55', $response->json('data.2.detail'));
        self::assertSame('TRACK-77', $response->json('data.3.detail'));
    }

    public function test_cancellation_appears_with_its_reason(): void
    {
        Sanctum::actingAs(User::factory()->create());

        $orderId = $this->placeOrder();
        $this->postJson("/api/orders/{$orderId}/cancel", ['reason' => 'changed my mind'])->assertOk();

        $response = $this->getJson("/api/orders/{$orderId}/timeline")->assertOk();

        self::assertSame(
            ['placed', 'confirmed', 'cancelled'],
            array_column($response->json('data'), 'status'),
        );
        self::assertSame('changed my mind', $response->json('data.2.detail'));
    }

    public function test_the_timeline_is_private_to_the_owner(): void
    {
        Sanctum::actingAs(User::factory()->create());
        $orderId = $this->placeOrder();

        app('auth')->forgetGuards();
        Sanctum::actingAs(User::factory()->create());

        $this->getJson("/api/orders/{$orderId}/timeline")->assertForbidden();
    }

    private function placeOrder(): string
    {
        return $this->postJson('/api/orders', [
            'customer_email' => 'customer@example.com',
            'address' => ['line1' => 'King Fahd Rd', 'city' => 'Riyadh', 'country' => 'SA'],
            'currency' => 'SAR',
            'lines' => [['sku' => 'KB-100', 'quantity' => 2, 'unit_price' => 3000]],
        ])->assertCreated()->json('id');
    }
}
