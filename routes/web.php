<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\ProductController;
use App\Http\Middleware\Authentication;
use App\Http\Controllers\Auth\AuthenticatedSessionController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\Api\CustomerController;
use App\Http\Controllers\Api\SupplierController;
use App\Http\Controllers\Api\ProductCategoryController;
use App\Http\Controllers\Api\MeasurementUnitController;
use App\Http\Controllers\Api\ProductController as ApiProductController;

Route::prefix('/api/auth')->group(function () {
    Route::post('/login', [AuthenticatedSessionController::class, 'store']);

    Route::middleware(Authentication::class)->group(function () {
        Route::get('/user', [AuthenticatedSessionController::class, 'user']);
        Route::post('/logout', [AuthenticatedSessionController::class, 'destroy']);
    });
});

Route::middleware(Authentication::class)->get('/api/dashboard/summary', [DashboardController::class, 'summary']);
Route::middleware(Authentication::class)->apiResource('/api/customers', CustomerController::class);
Route::middleware(Authentication::class)->patch('/api/customers/{customer}/status', [CustomerController::class, 'changeStatus']);
Route::middleware(Authentication::class)->apiResource('/api/suppliers', SupplierController::class);
Route::middleware(Authentication::class)->patch('/api/suppliers/{supplier}/status', [SupplierController::class, 'changeStatus']);
Route::middleware(Authentication::class)->apiResource('/api/product-categories', ProductCategoryController::class);
Route::middleware(Authentication::class)->patch('/api/product-categories/{product_category}/status', [ProductCategoryController::class, 'changeStatus']);
Route::middleware(Authentication::class)->apiResource('/api/measurement-units', MeasurementUnitController::class);
Route::middleware(Authentication::class)->patch('/api/measurement-units/{measurement_unit}/status', [MeasurementUnitController::class, 'changeStatus']);
Route::middleware(Authentication::class)->apiResource('/api/products', ApiProductController::class);
Route::middleware(Authentication::class)->patch('/api/products/{product}/status', [ApiProductController::class, 'changeStatus']);

Route::resource('/products', ProductController::class)->middleware(Authentication::class);


// SPA route - Laravel will handle all routes and Vue Router will take over
Route::get('/{any}', function () {
    return view('welcome');
})->where('any', '.*');
