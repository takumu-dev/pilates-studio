<?php

declare(strict_types=1);

use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Route;

Route::inertia('/', 'Welcome')->name('home');

Route::middleware(['auth', 'verified'])->group(function () {
    Route::inertia('dashboard', 'Dashboard')->name('dashboard');
});

// Each module has its own route file, so that two modules can change at the same time without a conflict.
foreach (File::glob(__DIR__.'/modules/*.php') as $file) {
    require $file;
}

// An address without a route does not know the user. With this route, the page is in the language of the user.
Route::fallback(fn () => abort(404));
