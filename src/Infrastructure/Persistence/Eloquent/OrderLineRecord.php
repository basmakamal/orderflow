<?php

declare(strict_types=1);

namespace Orderflow\Infrastructure\Persistence\Eloquent;

use Illuminate\Database\Eloquent\Model;

final class OrderLineRecord extends Model
{
    protected $table = 'order_lines';

    public $timestamps = false;

    protected $guarded = [];
}
