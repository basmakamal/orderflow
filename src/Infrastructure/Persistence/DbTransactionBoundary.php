<?php

declare(strict_types=1);

namespace Orderflow\Infrastructure\Persistence;

use Illuminate\Database\ConnectionInterface;
use Orderflow\Application\Port\TransactionBoundary;

final class DbTransactionBoundary implements TransactionBoundary
{
    public function __construct(
        private readonly ConnectionInterface $connection,
    ) {}

    public function transactional(callable $operation): mixed
    {
        return $this->connection->transaction(\Closure::fromCallable($operation));
    }
}
