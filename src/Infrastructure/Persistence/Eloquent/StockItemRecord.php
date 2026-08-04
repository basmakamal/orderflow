<?php

declare(strict_types=1);

namespace Orderflow\Infrastructure\Persistence\Eloquent;

use Illuminate\Database\Eloquent\Model;

/**
 * @property string $sku
 * @property int $on_hand
 * @property int $reserved
 */
final class StockItemRecord extends Model
{
    protected $table = 'stock_items';

    protected $primaryKey = 'sku';

    protected $keyType = 'string';

    public $incrementing = false;

    protected $guarded = [];
}
