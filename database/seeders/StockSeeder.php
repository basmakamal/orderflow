<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Orderflow\Infrastructure\Persistence\Eloquent\StockItemRecord;

class StockSeeder extends Seeder
{
    public function run(): void
    {
        $items = [
            ['sku' => 'KB-100', 'on_hand' => 120],
            ['sku' => 'MS-200', 'on_hand' => 80],
            ['sku' => 'MN-270', 'on_hand' => 25],
            ['sku' => 'HS-330', 'on_hand' => 60],
        ];

        foreach ($items as $item) {
            StockItemRecord::firstOrCreate(['sku' => $item['sku']], [
                'on_hand' => $item['on_hand'],
                'reserved' => 0,
            ]);
        }
    }
}
