<?php

declare(strict_types=1);

namespace Orderflow\Infrastructure\Persistence;

use Orderflow\Application\Dashboard\Dashboard;
use Orderflow\Application\Dashboard\OrderStatistics;
use Orderflow\Infrastructure\Persistence\Eloquent\OrderRecord;

final class EloquentDashboard implements Dashboard
{
    public function orderStatistics(): OrderStatistics
    {
        $byStatus = OrderRecord::query()
            ->selectRaw('status, count(*) as total')
            ->groupBy('status')
            ->pluck('total', 'status')
            ->map(fn ($count): int => (int) $count)
            ->all();

        return new OrderStatistics(array_sum($byStatus), $byStatus);
    }
}
