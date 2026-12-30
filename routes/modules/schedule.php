<?php

declare(strict_types=1);

use App\Modules\Schedule\Http\ScheduleController;
use Illuminate\Support\Facades\Route;

Route::middleware(['auth', 'verified'])->group(function () {
    Route::get('schedule', ScheduleController::class)->name('schedule');
});
