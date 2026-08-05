<?php

declare(strict_types=1);

namespace Orderflow\Application\Dashboard;

interface Dashboard
{
    public function orderStatistics(): OrderStatistics;
}
