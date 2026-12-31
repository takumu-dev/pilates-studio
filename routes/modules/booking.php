<?php

declare(strict_types=1);

use App\Modules\Booking\Http\BookingController;
use App\Modules\People\Data\Permission;
use Illuminate\Support\Facades\Route;

// More than 18 digits can be too large for an integer.
Route::middleware(['auth', 'verified'])->where(['session' => '[0-9]{1,18}'])->can(Permission::BookForSelf)->group(function () {
    Route::get('sessions/{session}/book', [BookingController::class, 'create'])
        ->name('bookings.create');
    Route::post('sessions/{session}/bookings', [BookingController::class, 'store'])
        ->name('bookings.store');
});
