<?php

declare(strict_types=1);

use App\Modules\Booking\Http\BookingController;
use Illuminate\Support\Facades\Route;

Route::middleware(['auth', 'verified'])->group(function () {
    Route::get('sessions/{session}/book', [BookingController::class, 'create'])
        ->whereNumber('session')
        ->name('bookings.create');
    Route::post('sessions/{session}/bookings', [BookingController::class, 'store'])
        ->whereNumber('session')
        ->name('bookings.store');
});
