<?php

use App\Http\Controllers\Settings\AccessController;
use App\Http\Controllers\Settings\OrganizationController;
use App\Http\Controllers\Settings\ProfileController;
use App\Http\Controllers\Settings\SecurityController;
use App\Support\AccessPages;
use Illuminate\Auth\Middleware\RequirePassword;
use Illuminate\Support\Facades\Route;

Route::middleware(['auth', 'organization'])->group(function () {
    Route::redirect('settings', '/settings/profile');

    Route::get('settings/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::patch('settings/profile', [ProfileController::class, 'update'])->name('profile.update');
});

Route::middleware(['auth', 'verified', 'organization'])->group(function () {
    Route::delete('settings/profile', [ProfileController::class, 'destroy'])->name('profile.destroy');

    Route::get('settings/security', [SecurityController::class, 'edit'])
        ->middleware(RequirePassword::class)
        ->name('security.edit');

    Route::put('settings/password', [SecurityController::class, 'update'])
        ->middleware('throttle:6,1')
        ->name('user-password.update');

    Route::inertia('settings/appearance', 'settings/appearance')->name('appearance.edit');

    Route::get('settings/organization', [OrganizationController::class, 'edit'])
        ->middleware('page.access:'.AccessPages::SETTINGS_ACCESS)
        ->name('organization.edit');

    Route::patch('settings/organization', [OrganizationController::class, 'update'])
        ->middleware('page.access:'.AccessPages::SETTINGS_ACCESS)
        ->name('organization.update');

    Route::get('settings/access', [AccessController::class, 'edit'])
        ->middleware('page.access:'.AccessPages::SETTINGS_ACCESS)
        ->name('access.edit');

    Route::patch('settings/access', [AccessController::class, 'update'])
        ->middleware('page.access:'.AccessPages::SETTINGS_ACCESS)
        ->name('access.update');
});

Route::get('.well-known/passkey-endpoints', function () {
    return response()->json([
        'enroll' => route('security.edit'),
        'manage' => route('security.edit'),
    ]);
})->name('well-known.passkeys');
