<?php

declare(strict_types=1);

use App\Modules\People\Data\Permission;
use App\Modules\Places\Http\LocationController;
use App\Modules\Places\Http\RoomController;
use Illuminate\Support\Facades\Route;

// More than 18 digits can be too large for an integer.
Route::pattern('location', '[0-9]{1,18}');
Route::pattern('room', '[0-9]{1,18}');

Route::middleware(['auth', 'verified'])->prefix('locations')->group(function () {
    Route::controller(LocationController::class)->name('locations.')->group(function () {
        Route::get('/', 'index')->can(Permission::ManageRooms)->name('index');

        Route::can(Permission::ManageLocations)->group(function () {
            Route::get('new', 'create')->name('create');
            Route::post('/', 'store')->name('store');
            Route::get('{location}', 'edit')->name('edit');
            Route::put('{location}', 'update')->name('update');
        });
    });

    Route::controller(RoomController::class)->name('rooms.')->can(Permission::ManageRooms)->group(function () {
        Route::get('{location}/rooms/new', 'create')->name('create');
        Route::post('{location}/rooms', 'store')->name('store');
        Route::get('rooms/{room}', 'edit')->name('edit');
        Route::put('rooms/{room}', 'update')->name('update');
    });
});
