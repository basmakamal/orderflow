<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Orderflow\Infrastructure\Persistence\Eloquent\StockItemRecord;
use Tests\TestCase;

final class DashboardTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        StockItemRecord::create(['sku' => 'KB-100', 'on_hand' => 100, 'reserved' => 0]);
    }

    public function test_counts_orders_per_status(): void
    {
        Sanctum::actingAs(User::factory()->create());

        $this->placeOrder();
        $this->placeOrder();

        $paid = $this->placeOrder();
        $this->postJson("/api/orders/{$paid}/pay", ['payment_reference' => 'PAY-1'])->assertOk();

        $cancelled = $this->placeOrder();
        $this->postJson("/api/orders/{$cancelled}/cancel", ['reason' => 'test'])->assertOk();

        $this->getJson('/api/dashboard/orders')
            ->assertOk()
            ->assertJsonPath('total', 4)
            ->assertJsonPath('by_status.confirmed', 2)
            ->assertJsonPath('by_status.paid', 1)
            ->assertJsonPath('by_status.cancelled', 1);
    }

    public function test_empty_system_reports_zero(): void
    {
        Sanctum::actingAs(User::factory()->create());

        $this->getJson('/api/dashboard/orders')
            ->assertOk()
            ->assertJsonPath('total', 0);
    }

    public function test_requires_authentication(): void
    {
        $this->getJson('/api/dashboard/orders')->assertUnauthorized();
    }

    public function test_revenue_counts_only_paid_orders(): void
    {
        Sanctum::actingAs(User::factory()->create());

        $this->placeOrder();

        $paid = $this->placeOrder();
        $this->postJson("/api/orders/{$paid}/pay", ['payment_reference' => 'PAY-1'])->assertOk();

        $alsoPaid = $this->placeOrder();
        $this->postJson("/api/orders/{$alsoPaid}/pay", ['payment_reference' => 'PAY-2'])->assertOk();

        // Two paid orders x 2 units x 3000 = 12000; the confirmed one is excluded.
        $this->getJson('/api/dashboard/revenue')
            ->assertOk()
            ->assertJsonPath('revenue.SAR', 12000);
    }

    public function test_revenue_is_empty_when_nothing_is_paid(): void
    {
        Sanctum::actingAs(User::factory()->create());

        $this->placeOrder();

        $this->getJson('/api/dashboard/revenue')
            ->assertOk()
            ->assertExactJson(['revenue' => []]);
    }

    public function test_low_stock_uses_available_not_on_hand(): void
    {
        Sanctum::actingAs(User::factory()->create());
        StockItemRecord::create(['sku' => 'MS-200', 'on_hand' => 20, 'reserved' => 17]);
        StockItemRecord::create(['sku' => 'MN-270', 'on_hand' => 4, 'reserved' => 0]);

        $response = $this->getJson('/api/dashboard/low-stock')->assertOk();

        $skus = array_column($response->json('data'), 'sku');

        self::assertSame(['MN-270', 'MS-200'], $skus);
        self::assertNotContains('KB-100', $skus);
    }

    public function test_low_stock_threshold_is_adjustable(): void
    {
        Sanctum::actingAs(User::factory()->create());
        StockItemRecord::create(['sku' => 'MS-200', 'on_hand' => 30, 'reserved' => 0]);

        $this->getJson('/api/dashboard/low-stock?threshold=50')
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.sku', 'MS-200');

        $this->getJson('/api/dashboard/low-stock?threshold=100')
            ->assertOk()
            ->assertJsonCount(2, 'data');

        $this->getJson('/api/dashboard/low-stock?threshold=-1')
            ->assertUnprocessable();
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
