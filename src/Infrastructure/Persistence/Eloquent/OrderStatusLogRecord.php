<?php

declare(strict_types=1);

namespace Orderflow\Infrastructure\Persistence\Eloquent;

use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Model;

/**
 * @property int $id
 * @property string $order_id
 * @property string $status
 * @property string|null $detail
 * @property CarbonImmutable $occurred_at
 */
final class OrderStatusLogRecord extends Model
{
    protected $table = 'order_status_log';

    public $timestamps = false;

    protected $guarded = [];

    protected function casts(): array
    {
        return [
            'occurred_at' => 'immutable_datetime',
        ];
    }
}
