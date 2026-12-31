<?php

declare(strict_types=1);

use App\Modules\People\Data\Permission;
use App\Modules\Schedule\Http\ClassTypeController;
use App\Modules\Schedule\Http\ScheduleController;
use App\Modules\Schedule\Http\SessionController;
use Illuminate\Support\Facades\Route;

// A member sees the schedule before the email check, but cannot book.
Route::middleware('auth')->group(function () {
    Route::get('schedule', ScheduleController::class)->name('schedule');
});

// More than 18 digits can be too large for an integer.
Route::middleware(['auth', 'verified'])->where(['session' => '[0-9]{1,18}', 'type' => '[0-9]{1,18}'])->group(function () {
    Route::can(Permission::ManageSessions)->name('sessions.')->group(function () {
        Route::get('sessions/new', [SessionController::class, 'create'])->name('create');
        Route::post('sessions', [SessionController::class, 'store'])->name('store');
        Route::get('sessions/{session}', [SessionController::class, 'show'])->name('show');
        Route::put('sessions/{session}', [SessionController::class, 'update'])->name('update');
        Route::post('sessions/{session}/cancel', [SessionController::class, 'cancel'])->name('cancel');
    });

    Route::can(Permission::ManageSettings)->name('class-types.')->group(function () {
        Route::get('class-types', [ClassTypeController::class, 'index'])->name('index');
        Route::post('class-types', [ClassTypeController::class, 'store'])->name('store');
        Route::put('class-types/{type}', [ClassTypeController::class, 'update'])->name('update');
    });
});
