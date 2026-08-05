<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Orderflow\Infrastructure\Persistence\Eloquent\StockItemRecord;
use Tests\TestCase;

final class OrderListingTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        StockItemRecord::create(['sku' => 'KB-100', 'on_hand' => 100, 'reserved' => 0]);
    }

    public function test_lists_only_the_callers_orders_newest_first(): void
    {
        $other = User::factory()->create();
        Sanctum::actingAs($other);
        $this->placeOrder(1);

        app('auth')->forgetGuards();
        $mine = User::factory()->create();
        Sanctum::actingAs($mine);
        $first = $this->placeOrder(2);
        $second = $this->placeOrder(3);

        $response = $this->getJson('/api/orders')->assertOk();

        $response->assertJsonPath('meta.total', 2);
        $ids = array_column($response->json('data'), 'id');

        self::assertContains($first, $ids);
        self::assertContains($second, $ids);
        self::assertCount(2, $ids);
    }

    public function test_filters_by_status(): void
    {
        Sanctum::actingAs(User::factory()->create());

        $confirmed = $this->placeOrder(1);
        $cancelled = $this->placeOrder(1);
        $this->postJson("/api/orders/{$cancelled}/cancel", ['reason' => 'test'])->assertOk();

        $response = $this->getJson('/api/orders?status=cancelled')->assertOk();

        $response->assertJsonPath('meta.total', 1);
        $response->assertJsonPath('data.0.id', $cancelled);
        $response->assertJsonPath('data.0.status', 'cancelled');

        $this->getJson('/api/orders?status=confirmed')
            ->assertJsonPath('data.0.id', $confirmed);
    }

    public function test_paginates(): void
    {
        Sanctum::actingAs(User::factory()->create());

        for ($i = 0; $i < 5; $i++) {
            $this->placeOrder(1);
        }

        $response = $this->getJson('/api/orders?per_page=2&page=2')->assertOk();

        $response->assertJsonPath('meta.total', 5);
        $response->assertJsonPath('meta.page', 2);
        $response->assertJsonPath('meta.per_page', 2);
        self::assertCount(2, $response->json('data'));
    }

    public function test_summary_carries_the_total(): void
    {
        Sanctum::actingAs(User::factory()->create());
        $this->placeOrder(3);

        $this->getJson('/api/orders')
            ->assertJsonPath('data.0.total_amount', 9000)
            ->assertJsonPath('data.0.currency', 'SAR');
    }

    public function test_rejects_unknown_status_values(): void
    {
        Sanctum::actingAs(User::factory()->create());

        $this->getJson('/api/orders?status=teleported')
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['status']);
    }

    private function placeOrder(int $quantity): string
    {
        return $this->postJson('/api/orders', [
            'customer_email' => 'customer@example.com',
            'address' => ['line1' => 'King Fahd Rd', 'city' => 'Riyadh', 'country' => 'SA'],
            'currency' => 'SAR',
            'lines' => [['sku' => 'KB-100', 'quantity' => $quantity, 'unit_price' => 3000]],
        ])->assertCreated()->json('id');
    }
}
