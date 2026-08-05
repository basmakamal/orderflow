<?php

declare(strict_types=1);

namespace Orderflow\Presentation\Http\Controllers;

use Illuminate\Http\JsonResponse;
use Orderflow\Application\Dashboard\Dashboard;
use Orderflow\Application\Inventory\Query\StockLevel;
use Orderflow\Presentation\Http\Requests\LowStockRequest;

final class DashboardController
{
    public function orders(Dashboard $dashboard): JsonResponse
    {
        return new JsonResponse($dashboard->orderStatistics()->toArray());
    }

    public function revenue(Dashboard $dashboard): JsonResponse
    {
        return new JsonResponse(['revenue' => (object) $dashboard->revenueByCurrency()]);
    }

    public function lowStock(LowStockRequest $request, Dashboard $dashboard): JsonResponse
    {
        $levels = $dashboard->lowStock($request->integer('threshold', 5));

        return new JsonResponse([
            'data' => array_map(
                static fn (StockLevel $level): array => $level->toArray(),
                $levels,
            ),
        ]);
    }
}
