<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Orderflow\Infrastructure\Persistence\Eloquent\StockItemRecord;
use Tests\TestCase;

final class StockLevelsTest extends TestCase
{
    use RefreshDatabase;

    public function test_lists_stock_with_computed_availability(): void
    {
        Sanctum::actingAs(User::factory()->create());
        StockItemRecord::create(['sku' => 'KB-100', 'on_hand' => 10, 'reserved' => 3]);
        StockItemRecord::create(['sku' => 'MS-200', 'on_hand' => 5, 'reserved' => 0]);

        $this->getJson('/api/stock')
            ->assertOk()
            ->assertJsonCount(2, 'data')
            ->assertJsonPath('data.0.sku', 'KB-100')
            ->assertJsonPath('data.0.available', 7)
            ->assertJsonPath('data.1.available', 5);
    }

    public function test_shows_a_single_sku(): void
    {
        Sanctum::actingAs(User::factory()->create());
        StockItemRecord::create(['sku' => 'KB-100', 'on_hand' => 10, 'reserved' => 3]);

        $this->getJson('/api/stock/KB-100')
            ->assertOk()
            ->assertJsonPath('sku', 'KB-100')
            ->assertJsonPath('on_hand', 10)
            ->assertJsonPath('reserved', 3)
            ->assertJsonPath('available', 7);
    }

    public function test_unknown_sku_returns_404(): void
    {
        Sanctum::actingAs(User::factory()->create());

        $this->getJson('/api/stock/GONE-1')->assertNotFound();
    }

    public function test_requires_authentication(): void
    {
        $this->getJson('/api/stock')->assertUnauthorized();
    }

    public function test_reservations_show_up_in_the_levels(): void
    {
        Sanctum::actingAs(User::factory()->create());
        StockItemRecord::create(['sku' => 'KB-100', 'on_hand' => 10, 'reserved' => 0]);

        $this->postJson('/api/orders', [
            'customer_email' => 'customer@example.com',
            'address' => ['line1' => 'King Fahd Rd', 'city' => 'Riyadh', 'country' => 'SA'],
            'currency' => 'SAR',
            'lines' => [['sku' => 'KB-100', 'quantity' => 4, 'unit_price' => 3000]],
        ])->assertCreated();

        $this->getJson('/api/stock/KB-100')
            ->assertJsonPath('reserved', 4)
            ->assertJsonPath('available', 6);
    }
}
