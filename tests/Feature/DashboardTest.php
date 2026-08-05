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
