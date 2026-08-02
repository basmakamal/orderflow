<?php

declare(strict_types=1);

namespace Orderflow\Infrastructure\Persistence\Eloquent;

use Illuminate\Database\Eloquent\Model;

final class ShipmentRecord extends Model
{
    protected $table = 'shipments';

    protected $keyType = 'string';

    public $incrementing = false;

    protected $guarded = [];
}
