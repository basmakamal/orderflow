<?php

declare(strict_types=1);

namespace Tests\Support;

use Orderflow\Application\Port\TransactionBoundary;

final class NoTransaction implements TransactionBoundary
{
    public function transactional(callable $operation): mixed
    {
        return $operation();
    }
}
