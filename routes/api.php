<?php

use App\Http\Controllers\CategoryController;
use App\Http\Controllers\CheckoutController;
use App\Http\Controllers\OrderController;
use App\Http\Controllers\ProductController;
use App\Http\Controllers\TrackingController;
use Illuminate\Support\Facades\Route;

Route::get('/products', [ProductController::class, 'apiIndex']);
Route::get('/categories', [CategoryController::class, 'apiIndex']);
Route::get('/orders/track/{orderNumber}', [TrackingController::class, 'apiTrack']);
Route::post('/orders/mine', [OrderController::class, 'apiMine']);
Route::post('/shipping/calculate', [CheckoutController::class, 'quote']);
Route::post('/orders', [CheckoutController::class, 'store']);
