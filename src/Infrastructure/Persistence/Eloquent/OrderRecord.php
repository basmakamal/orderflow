<?php

declare(strict_types=1);

namespace Orderflow\Infrastructure\Persistence\Eloquent;

use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * @property string $id
 * @property int $user_id
 * @property string $customer_email
 * @property string $status
 * @property string $address_line1
 * @property string $address_city
 * @property string $address_country
 * @property string $currency
 * @property string|null $payment_reference
 * @property string|null $tracking_number
 * @property string|null $cancellation_reason
 * @property CarbonImmutable $placed_at
 * @property Collection<int, OrderLineRecord> $lines
 */
final class OrderRecord extends Model
{
    protected $table = 'orders';

    protected $keyType = 'string';

    public $incrementing = false;

    protected $guarded = [];

    protected function casts(): array
    {
        return [
            'placed_at' => 'immutable_datetime',
        ];
    }

    /**
     * @return HasMany<OrderLineRecord, $this>
     */
    public function lines(): HasMany
    {
        return $this->hasMany(OrderLineRecord::class, 'order_id');
    }
}
