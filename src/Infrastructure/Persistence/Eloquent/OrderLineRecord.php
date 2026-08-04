<?php

declare(strict_types=1);

namespace Orderflow\Infrastructure\Persistence\Eloquent;

use Illuminate\Database\Eloquent\Model;

/**
 * @property int $id
 * @property string $order_id
 * @property string $sku
 * @property int $quantity
 * @property int $unit_price
 */
final class OrderLineRecord extends Model
{
    protected $table = 'order_lines';

    public $timestamps = false;

    protected $guarded = [];
}
