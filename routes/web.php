<?php

use Illuminate\Support\Facades\Route;

Route::inertia('/', 'Welcome')->name('home');

Route::middleware(['auth', 'verified'])->group(function () {
    Route::inertia('dashboard', 'Dashboard')->name('dashboard');
});

// Each module has its own route file, so that two modules can change at the same time without a conflict.
foreach (glob(__DIR__.'/modules/*.php') ?: [] as $file) {
    require $file;
}
