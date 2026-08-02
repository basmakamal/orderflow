<?php

declare(strict_types=1);

namespace Orderflow\Application\Port;

interface TransactionBoundary
{
    /**
     * @template T
     *
     * @param  callable(): T  $operation
     * @return T
     */
    public function transactional(callable $operation): mixed;
}
