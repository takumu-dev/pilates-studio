<?php

declare(strict_types=1);

use App\Modules\Schedule\Http\ScheduleController;
use Illuminate\Support\Facades\Route;

// A member sees the schedule before the email check, but cannot book.
Route::middleware('auth')->group(function () {
    Route::get('schedule', ScheduleController::class)->name('schedule');
});
