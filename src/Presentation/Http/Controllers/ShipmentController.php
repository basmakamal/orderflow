<?php

declare(strict_types=1);

namespace Orderflow\Presentation\Http\Controllers;

use Illuminate\Http\JsonResponse;
use Orderflow\Application\Shipping\DispatchShipment;
use Orderflow\Application\Shipping\DispatchShipmentHandler;
use Orderflow\Application\Shipping\MarkShipmentDelivered;
use Orderflow\Application\Shipping\MarkShipmentDeliveredHandler;
use Orderflow\Presentation\Http\Requests\DispatchShipmentRequest;

final class ShipmentController
{
    public function dispatch(
        string $shipmentId,
        DispatchShipmentRequest $request,
        DispatchShipmentHandler $handler,
    ): JsonResponse {
        $handler(new DispatchShipment($shipmentId, $request->string('tracking_number')->value()));

        return new JsonResponse(['status' => 'dispatched']);
    }

    public function deliver(string $shipmentId, MarkShipmentDeliveredHandler $handler): JsonResponse
    {
        $handler(new MarkShipmentDelivered($shipmentId));

        return new JsonResponse(['status' => 'delivered']);
    }
}
