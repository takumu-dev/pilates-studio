<?php

declare(strict_types=1);

use App\Modules\Credits\Http\CreditController;
use App\Modules\People\Data\Permission;
use Illuminate\Support\Facades\Route;

Route::middleware(['auth', 'verified'])->group(function () {
    Route::get('credits', [CreditController::class, 'index'])->can(Permission::SeeOwnCredits)->name('credits.index');
});
