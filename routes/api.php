<?php

use Illuminate\Support\Facades\Route;
use Orderflow\Presentation\Http\Controllers\AuthController;
use Orderflow\Presentation\Http\Controllers\DashboardController;
use Orderflow\Presentation\Http\Controllers\NotificationController;
use Orderflow\Presentation\Http\Controllers\OrderController;
use Orderflow\Presentation\Http\Controllers\ShipmentController;
use Orderflow\Presentation\Http\Controllers\StockController;

Route::post('/auth/register', [AuthController::class, 'register']);
Route::post('/auth/login', [AuthController::class, 'login']);

Route::middleware('auth:sanctum')->group(function () {
    Route::get('/auth/me', [AuthController::class, 'me']);
    Route::post('/auth/logout', [AuthController::class, 'logout']);

    Route::post('/orders', [OrderController::class, 'store']);
    Route::get('/orders', [OrderController::class, 'index']);
    Route::get('/orders/{orderId}', [OrderController::class, 'show']);
    Route::get('/orders/{orderId}/timeline', [OrderController::class, 'timeline']);
    Route::get('/orders/{orderId}/shipment', [OrderController::class, 'shipment']);
    Route::post('/orders/{orderId}/pay', [OrderController::class, 'pay']);
    Route::post('/orders/{orderId}/cancel', [OrderController::class, 'cancel']);

    Route::post('/shipments/{shipmentId}/dispatch', [ShipmentController::class, 'dispatch']);
    Route::post('/shipments/{shipmentId}/deliver', [ShipmentController::class, 'deliver']);

    Route::get('/stock', [StockController::class, 'index']);
    Route::get('/stock/{sku}', [StockController::class, 'show']);

    Route::get('/dashboard/orders', [DashboardController::class, 'orders']);
    Route::get('/dashboard/revenue', [DashboardController::class, 'revenue']);
    Route::get('/dashboard/low-stock', [DashboardController::class, 'lowStock']);

    Route::get('/notifications', [NotificationController::class, 'index']);
    Route::post('/notifications/{notificationId}/read', [NotificationController::class, 'markRead']);
});
