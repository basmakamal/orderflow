<?php

declare(strict_types=1);

namespace Orderflow\Presentation\Http\Controllers;

use Illuminate\Http\JsonResponse;
use Orderflow\Application\Dashboard\Dashboard;

final class DashboardController
{
    public function orders(Dashboard $dashboard): JsonResponse
    {
        return new JsonResponse($dashboard->orderStatistics()->toArray());
    }
}
