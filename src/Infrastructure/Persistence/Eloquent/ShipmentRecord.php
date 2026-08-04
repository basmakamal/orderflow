<?php

declare(strict_types=1);

namespace Orderflow\Infrastructure\Persistence\Eloquent;

use Illuminate\Database\Eloquent\Model;

/**
 * @property string $id
 * @property string $order_id
 * @property string $address_line1
 * @property string $address_city
 * @property string $address_country
 * @property string $status
 * @property string|null $tracking_number
 */
final class ShipmentRecord extends Model
{
    protected $table = 'shipments';

    protected $keyType = 'string';

    public $incrementing = false;

    protected $guarded = [];
}
