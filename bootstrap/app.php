<?php

use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\JsonResponse;
use Orderflow\Application\Order\Exception\OrderAccessDenied;
use Orderflow\Domain\Inventory\Exception\StockItemNotFound;
use Orderflow\Domain\Order\Exception\OrderNotFound;
use Orderflow\Domain\Shipping\Exception\ShipmentNotFound;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        api: __DIR__.'/../routes/api.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        //
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        $exceptions->render(fn (OrderAccessDenied $e) => new JsonResponse(['message' => $e->getMessage()], 403));
        $exceptions->render(fn (OrderNotFound $e) => new JsonResponse(['message' => $e->getMessage()], 404));
        $exceptions->render(fn (ShipmentNotFound $e) => new JsonResponse(['message' => $e->getMessage()], 404));
        $exceptions->render(fn (StockItemNotFound $e) => new JsonResponse(['message' => $e->getMessage()], 404));
        $exceptions->render(fn (DomainException $e) => new JsonResponse(['message' => $e->getMessage()], 422));
    })->create();
