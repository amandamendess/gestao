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
use App\Http\Controllers\Api\StockController;
use App\Http\Controllers\Api\SaleController;
use App\Http\Controllers\Api\SalePaymentController;
use App\Http\Controllers\Api\PurchaseController;
use App\Http\Controllers\Api\PurchasePaymentController;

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
Route::middleware(Authentication::class)->get('/api/stock', [StockController::class, 'index']);
Route::middleware(Authentication::class)->get('/api/stock/products', [StockController::class, 'productOptions']);
Route::middleware(Authentication::class)->get('/api/stock/products/{product}', [StockController::class, 'product']);
Route::middleware(Authentication::class)->get('/api/stock/movements', [StockController::class, 'movements']);
Route::middleware(Authentication::class)->post('/api/stock/entries', [StockController::class, 'entry']);
Route::middleware(Authentication::class)->post('/api/stock/exits', [StockController::class, 'exit']);
Route::middleware(Authentication::class)->post('/api/stock/adjustments', [StockController::class, 'adjustment']);
Route::middleware(Authentication::class)->get('/api/sales/customers/options', [SaleController::class, 'customerOptions']);
Route::middleware(Authentication::class)->get('/api/sales/products/options', [SaleController::class, 'productOptions']);
Route::middleware(Authentication::class)->apiResource('/api/sales', SaleController::class);
Route::middleware(Authentication::class)->post('/api/sales/{sale}/confirm', [SaleController::class, 'confirm']);
Route::middleware(Authentication::class)->post('/api/sales/{sale}/cancel', [SaleController::class, 'cancel']);
Route::middleware(Authentication::class)->post('/api/sales/{sale}/payments', [SalePaymentController::class, 'store']);
Route::middleware(Authentication::class)->get('/api/purchases/suppliers/options', [PurchaseController::class, 'supplierOptions']);
Route::middleware(Authentication::class)->get('/api/purchases/products/options', [PurchaseController::class, 'productOptions']);
Route::middleware(Authentication::class)->apiResource('/api/purchases', PurchaseController::class);
Route::middleware(Authentication::class)->post('/api/purchases/{purchase}/confirm', [PurchaseController::class, 'confirm']);
Route::middleware(Authentication::class)->post('/api/purchases/{purchase}/receive', [PurchaseController::class, 'receive']);
Route::middleware(Authentication::class)->post('/api/purchases/{purchase}/cancel', [PurchaseController::class, 'cancel']);
Route::middleware(Authentication::class)->post('/api/purchases/{purchase}/payments', [PurchasePaymentController::class, 'store']);

Route::resource('/products', ProductController::class)->middleware(Authentication::class);


// SPA route - Laravel will handle all routes and Vue Router will take over
Route::get('/{any}', function () {
    return view('welcome');
})->where('any', '.*');
