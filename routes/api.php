<?php

use Illuminate\Support\Facades\Route;
use Orderflow\Presentation\Http\Controllers\AuthController;
use Orderflow\Presentation\Http\Controllers\OrderController;
use Orderflow\Presentation\Http\Controllers\ShipmentController;

Route::post('/auth/register', [AuthController::class, 'register']);
Route::post('/auth/login', [AuthController::class, 'login']);

Route::post('/orders', [OrderController::class, 'store']);
Route::get('/orders/{orderId}', [OrderController::class, 'show']);
Route::get('/orders/{orderId}/shipment', [OrderController::class, 'shipment']);
Route::post('/orders/{orderId}/pay', [OrderController::class, 'pay']);
Route::post('/orders/{orderId}/cancel', [OrderController::class, 'cancel']);

Route::post('/shipments/{shipmentId}/dispatch', [ShipmentController::class, 'dispatch']);
Route::post('/shipments/{shipmentId}/deliver', [ShipmentController::class, 'deliver']);
