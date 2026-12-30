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

// Without this route, Laravel does not look who the user is, and the page for a wrong address is in the wrong language.
Route::any('{address}', fn () => abort(404))->where('address', '.*')->fallback();
