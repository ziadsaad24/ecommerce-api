<?php

use App\Http\Controllers\Api\Auth\AdminAuthController;
use App\Http\Controllers\Api\Auth\CartController;
use App\Http\Controllers\Api\Auth\CategoryController;
use App\Http\Controllers\Api\Auth\CustomerAuthController;
use App\Http\Controllers\Api\Auth\DeliveryAuthController;
use App\Http\Controllers\Api\Auth\ProductController;
use App\Http\Controllers\Api\CheckoutController;
use Illuminate\Support\Facades\Route;

Route::prefix('admin')->group(function () {
    Route::post('/register', [AdminAuthController::class, 'register']);
    Route::post('/login', [AdminAuthController::class, 'login']);

    Route::middleware(['auth:sanctum', 'isAdmin'])->group(function () {
        Route::post('/logout', [AdminAuthController::class, 'logout']);
        Route::get('/me', [AdminAuthController::class, 'me']);
        Route::get('/token', [AdminAuthController::class, 'getAccessToken']);
    });
});
Route::prefix('customer')->group(function () {
    Route::post('/register', [CustomerAuthController::class, 'register']);
    Route::post('/login', [CustomerAuthController::class, 'login']);

    Route::middleware(['auth:sanctum', 'isCustomer'])->group(function () {
        Route::post('/logout', [CustomerAuthController::class, 'logout']);
        Route::get('/me', [CustomerAuthController::class, 'me']);
        Route::get('/token', [CustomerAuthController::class, 'getAccessToken']);
    });
});
Route::prefix('delivery')->group(function () {
    Route::post('/register', [DeliveryAuthController::class, 'register']);
    Route::post('/login', [DeliveryAuthController::class, 'login']);

    Route::middleware(['auth:sanctum', 'isDelivery'])->group(function () {
        Route::post('/logout', [DeliveryAuthController::class, 'logout']);
        Route::get('/me', [DeliveryAuthController::class, 'me']);
        Route::get('/token', [DeliveryAuthController::class, 'getAccessToken']);
    });

});

// product routes and middleware is only for store , update , delete
Route::apiResource('products', ProductController::class)->only(['index', 'show']);
Route::middleware(['auth:sanctum', 'isAdmin', 'permission:create products'])->group(function () {
    Route::apiResource('products', ProductController::class)->except(['index', 'show']);

});
Route::apiResource('categories', CategoryController::class)->only(['index', 'show']);
Route::middleware(['auth:sanctum', 'isAdmin', 'permission:create categories'])->group(function () {
    Route::apiResource('categories', CategoryController::class)->except(['index', 'show']);

});
Route::get('/categories/{category}/products',[CategoryController::class, 'products']);

Route::middleware(['auth:sanctum', 'permission:create orders'])->group(function () {
    Route::apiResource('cart', CartController::class)->except(['show']);
});
Route::middleware(['auth:sanctum', 'permission:create orders'])->group(function () { 
        Route::post('/checkout',[CheckoutController::class,'checkout']);
         Route::get('/orders',[CheckoutController::class,'orderHistory']);
          Route::get('/orders/{orderId}',[CheckoutController::class,'orderDetails']);
});