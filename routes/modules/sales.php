<?php

declare(strict_types=1);

use App\Modules\People\Data\Permission;
use App\Modules\Sales\Http\InvoiceController;
use App\Modules\Sales\Http\ProductController;
use App\Modules\Sales\Http\SaleController;
use Illuminate\Support\Facades\Route;

// More than 18 digits can be too large for an integer.
Route::pattern('invoice', '[0-9]{1,18}');
Route::pattern('product', '[0-9]{1,18}');

Route::middleware(['auth', 'verified'])->group(function () {
    Route::controller(SaleController::class)->prefix('sales')->name('sales.')->can(Permission::Sell)->group(function () {
        Route::get('/', 'index')->name('index');
        Route::get('new', 'members')->name('members');
        Route::get('new/{person}', 'create')->name('create');
        Route::post('new/{person}', 'store')->name('store');
        Route::get('{invoice}', 'show')->name('show');
    });

    Route::controller(ProductController::class)->prefix('products')->name('products.')->can(Permission::ManageProducts)->group(function () {
        Route::get('/', 'index')->name('index');
        Route::get('new', 'create')->name('create');
        Route::post('/', 'store')->name('store');
        Route::get('{product}', 'edit')->name('edit');
        Route::put('{product}', 'update')->name('update');
        Route::put('{product}/sale', 'resume')->name('resume');
        Route::delete('{product}/sale', 'stop')->name('stop');
    });

    Route::controller(InvoiceController::class)->prefix('invoices')->name('invoices.')->group(function () {
        Route::get('/', 'index')->can(Permission::SeeOwnInvoices)->name('index');
        // The member and the staff of the location open the same page. The controller checks who asks.
        Route::get('{invoice}', 'show')->name('show');
    });
});
