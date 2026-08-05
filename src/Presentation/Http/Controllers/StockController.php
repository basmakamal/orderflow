<?php

declare(strict_types=1);

namespace Orderflow\Presentation\Http\Controllers;

use Illuminate\Http\JsonResponse;
use Orderflow\Application\Inventory\Query\ListStockLevels;
use Orderflow\Application\Inventory\Query\StockLevel;

final class StockController
{
    public function index(ListStockLevels $query): JsonResponse
    {
        return new JsonResponse([
            'data' => array_map(
                static fn (StockLevel $level): array => $level->toArray(),
                $query->all(),
            ),
        ]);
    }

    public function show(string $sku, ListStockLevels $query): JsonResponse
    {
        return new JsonResponse($query->bySku($sku)->toArray());
    }
}
