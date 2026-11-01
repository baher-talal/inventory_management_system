<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\ProductController;
use App\Http\Controllers\StockController;
use App\Http\Controllers\SaleController;
use App\Http\Controllers\AttendanceController;
use App\Http\Controllers\UserController;
use App\Http\Controllers\ReportController;
use App\Http\Controllers\SupplierController;
use App\Http\Controllers\PurchaseController;
use App\Http\Controllers\CategoryController;
use App\Http\Controllers\WarehouseController;
use App\Http\Controllers\DistributorController;
use App\Http\Controllers\StockTransferController;
use App\Http\Controllers\Auth\LoginController;

// Auth
Route::get('login',   [LoginController::class, 'showLoginForm'])->name('login');
Route::post('login',  [LoginController::class, 'login']);
Route::post('logout', [LoginController::class, 'logout'])->name('logout');

Route::middleware(['auth'])->group(function () {

    // Dashboard
    Route::get('/',          [DashboardController::class, 'index'])->name('home');
    Route::get('/dashboard', [DashboardController::class, 'index'])->name('dashboard');

    // Products
    Route::resource('products', ProductController::class);
    Route::get('/categories', [CategoryController::class, 'index'])->name('categories.index');
    Route::post('/categories', [CategoryController::class, 'store'])->name('categories.store');
    Route::put('/categories/{category}', [CategoryController::class, 'update'])->name('categories.update');
    Route::delete('/categories/{category}', [CategoryController::class, 'destroy'])->name('categories.destroy');

    // Stock
    Route::get('/stock/adjustments', [StockController::class, 'adjustments'])->name('stock.adjustments');
    Route::get('/stock',             [StockController::class, 'index'])->name('stock.index');
    Route::post('/stock/add',        [StockController::class, 'addStock'])->name('stock.add');
    Route::post('/stock/adjustment', [StockController::class, 'adjustment'])->name('stock.adjustment');
    Route::resource('warehouses', WarehouseController::class)->only(['index', 'show', 'create', 'store', 'edit', 'update']);
    Route::resource('distributors', DistributorController::class)->except(['show']);
    Route::get('/transfers', [StockTransferController::class, 'index'])->name('transfers.index');
    Route::get('/transfers/create', [StockTransferController::class, 'create'])->name('transfers.create');
    Route::post('/transfers', [StockTransferController::class, 'store'])->name('transfers.store');

    // Sales
    Route::get('/sales',          [SaleController::class, 'index'])->name('sales.index');
    Route::get('/sales/create',   [SaleController::class, 'create'])->name('sales.create');
    Route::post('/sales',         [SaleController::class, 'store'])->name('sales.store');
    Route::get('/sales/{sale}',   [SaleController::class, 'show'])->name('sales.show');

    // Suppliers and purchases
    Route::resource('suppliers', SupplierController::class)->except(['show']);
    Route::get('/purchases', [PurchaseController::class, 'index'])->name('purchases.index');
    Route::get('/purchases/create', [PurchaseController::class, 'create'])->name('purchases.create');
    Route::post('/purchases', [PurchaseController::class, 'store'])->name('purchases.store');
    Route::get('/purchases/{purchase}', [PurchaseController::class, 'show'])->name('purchases.show');

    // Attendance
    Route::get('/attendance',              [AttendanceController::class, 'index'])->name('attendance.index');
    Route::post('/attendance/check-in',    [AttendanceController::class, 'checkIn'])->name('attendance.check-in');
    Route::post('/attendance/check-out',   [AttendanceController::class, 'checkOut'])->name('attendance.check-out');
    Route::get('/attendance/report',       [AttendanceController::class, 'report'])->name('attendance.report');
    Route::get('/attendance/export',        [AttendanceController::class, 'exportDay'])->name('attendance.export');
    Route::get('/attendance/report/export', [AttendanceController::class, 'exportReport'])->name('attendance.report.export');
    Route::post('/attendance/record',      [AttendanceController::class, 'record'])->name('attendance.record');
    Route::post('/attendance/mark-absent', [AttendanceController::class, 'markAbsent'])->name('attendance.mark-absent');

    // Users
    Route::get('/users',              [UserController::class, 'index'])->name('users.index');
    Route::get('/users/create',       [UserController::class, 'create'])->name('users.create');
    Route::post('/users',             [UserController::class, 'store'])->name('users.store');
    Route::get('/users/{user}/edit',  [UserController::class, 'edit'])->name('users.edit');
    Route::put('/users/{user}',       [UserController::class, 'update'])->name('users.update');
    Route::delete('/users/{user}',    [UserController::class, 'destroy'])->name('users.destroy');

    // Reports
    Route::get('/reports',           [ReportController::class, 'index'])->name('reports.index');
    Route::get('/reports/sales',     [ReportController::class, 'sales'])->name('reports.sales');
    Route::get('/reports/sales/export', [ReportController::class, 'exportSales'])->name('reports.sales.export');
    Route::get('/reports/inventory', [ReportController::class, 'inventory'])->name('reports.inventory');
    Route::get('/reports/inventory/export', [ReportController::class, 'exportInventory'])->name('reports.inventory.export');
});
