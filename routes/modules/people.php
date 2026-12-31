<?php

declare(strict_types=1);

use App\Modules\People\Data\Permission;
use App\Modules\People\Http\HistoryController;
use App\Modules\People\Http\InvitationController;
use App\Modules\People\Http\TeamController;
use App\Modules\People\Http\TwoFactorSetupController;
use Illuminate\Auth\Middleware\RequirePassword;
use Illuminate\Support\Facades\Route;

// More than 18 digits can be too large for an integer.
Route::pattern('person', '[0-9]{1,18}');

Route::controller(InvitationController::class)->prefix('invitations/{person}/{hash}')->name('invitations.')->group(function () {
    Route::get('/', 'show')->name('show');
    Route::post('/', 'accept')->middleware('throttle:6,1')->name('accept');
    Route::put('/', 'renew')->middleware('throttle:6,1')->name('renew');
});

Route::middleware(['auth', RequirePassword::class])->controller(TwoFactorSetupController::class)->group(function () {
    Route::get('settings/two-factor', 'show')->name('two-factor-setup.show');
    Route::post('settings/two-factor', 'store')->middleware('throttle:two-factor-setup')->name('two-factor-setup.store');
    Route::get('settings/recovery-codes', 'showCodes')->name('recovery-codes.show');
    Route::post('settings/recovery-codes', 'renewCodes')->name('recovery-codes.store');
});

Route::middleware(['auth', 'verified'])->group(function () {
    // The menu of the staff on a phone.
    Route::inertia('menu', 'people/Menu')->name('menu');

    Route::controller(TeamController::class)->prefix('team')->name('team.')->can(Permission::ManageTeam)->group(function () {
        Route::get('/', 'index')->name('index');
        Route::get('new', 'create')->name('create');
        Route::post('/', 'store')->name('store');
        Route::get('{person}', 'edit')->name('edit');
        Route::put('{person}', 'update')->name('update');
        Route::delete('{person}', 'destroy')->name('destroy');
        Route::post('{person}/invitation', 'invite')->middleware('throttle:6,1')->name('invite');
    });

    Route::get('history', HistoryController::class)->can(Permission::SeeHistory)->name('history');
});
