<?php

declare(strict_types=1);

use App\Modules\Booking\Http\AttendanceController;
use App\Modules\Booking\Http\BookingController;
use App\Modules\Booking\Http\BookingSettingsController;
use App\Modules\Booking\Http\MemberBookingController;
use App\Modules\People\Data\Permission;
use Illuminate\Support\Facades\Route;

// More than 18 digits can be too large for an integer.
Route::pattern('booking', '[0-9]{1,18}');

Route::middleware(['auth', 'verified'])->where(['session' => '[0-9]{1,18}', 'spot' => '[0-9]{1,18}'])->group(function () {
    Route::controller(BookingController::class)->name('bookings.')->can(Permission::BookForSelf)->group(function () {
        Route::get('bookings', 'index')->name('index');
        Route::get('sessions/{session}/book', 'create')->name('create');
        Route::get('sessions/{session}/book/{spot}', 'review')->name('review');
        Route::post('sessions/{session}/bookings', 'store')->name('store');
        Route::get('bookings/{booking}', 'show')->name('show');
        Route::post('bookings/{booking}/cancel', 'cancel')->name('cancel');
    });

    // The staff makes and cancels these bookings for a member.
    Route::controller(MemberBookingController::class)->name('member-bookings.')->can(Permission::BookForMembers)->group(function () {
        Route::get('sessions/{session}/book-for-member', 'create')->name('create');
        Route::post('sessions/{session}/member-bookings', 'store')->name('store');
        Route::get('member-bookings/{booking}', 'show')->name('show');
        Route::post('member-bookings/{booking}/cancel', 'cancel')->name('cancel');
    });

    Route::controller(AttendanceController::class)->group(function () {
        Route::can(Permission::SeeOwnSessions)->name('my-sessions.')->group(function () {
            Route::get('my-sessions', 'index')->name('index');
            Route::get('my-sessions/{session}', 'show')->name('show');
        });
        Route::put('bookings/{booking}/attendance', 'update')->can(Permission::RecordAttendance)->name('attendance.update');
    });

    Route::controller(BookingSettingsController::class)->name('booking-settings.')->can(Permission::ManageSettings)->group(function () {
        Route::get('studio-settings', 'edit')->name('edit');
        Route::put('studio-settings', 'update')->name('update');
    });
});
