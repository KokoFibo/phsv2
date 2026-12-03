<?php

use App\Http\Controllers\AppearanceController;
use App\Http\Controllers\Auth\LoginController;
use App\Http\Controllers\Auth\PasswordResetController;
use App\Http\Controllers\BirthdayController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\GuideController;
use App\Http\Controllers\ImportController;
use App\Http\Controllers\Master\GroupController;
use App\Http\Controllers\Master\KotaController;
use App\Http\Controllers\Master\PanditaController;
use App\Http\Controllers\Master\ViharaController;
use App\Http\Controllers\MemberController;
use App\Http\Controllers\MemberExportController;
use App\Http\Controllers\MemberArchiveController;
use App\Http\Controllers\SettingsController;
use App\Http\Controllers\UserController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| There is no public registration: accounts are created by an administrator.
|--------------------------------------------------------------------------
*/

// Language / theme (also for visitors who are not signed in)
Route::post('/appearance', [AppearanceController::class, 'update'])->name('appearance');

Route::middleware('guest')->group(function () {
    Route::get('/login', [LoginController::class, 'create'])->name('login');
    Route::post('/login', [LoginController::class, 'store']);

    Route::get('/forgot-password', [PasswordResetController::class, 'forgot'])->name('password.request');
    Route::post('/forgot-password', [PasswordResetController::class, 'sendLink'])->middleware('throttle:6,1')->name('password.email');
    Route::get('/reset-password/{token}', [PasswordResetController::class, 'reset'])->name('password.reset');
    Route::post('/reset-password', [PasswordResetController::class, 'update'])->middleware('throttle:6,1')->name('password.update');
});

Route::post('/logout', [LoginController::class, 'destroy'])->middleware('auth')->name('logout');

// ---- Data entry (role: admin and above) ------------------------------------------------
Route::middleware(['auth', 'role:admin'])->group(function () {
    Route::redirect('/', '/dashboard');
    Route::get('/dashboard', DashboardController::class)->name('dashboard');
    Route::get('/dashboard/birthdays', BirthdayController::class)->name('dashboard.birthdays');

    Route::get('/members/export/excel', [MemberExportController::class, 'excel'])->name('members.export.excel');
    Route::get('/members/export/print', [MemberExportController::class, 'print'])->name('members.export.print');
    Route::get('/members/export/pdf', [MemberExportController::class, 'pdf'])->name('members.export.pdf');
    Route::post('/members/export/email', [MemberExportController::class, 'email'])->name('members.export.email');
    Route::post('/members/check-duplicate', [MemberController::class, 'checkDuplicate'])->name('members.check-duplicate');
    Route::resource('members', MemberController::class)->except(['show'])->whereNumber('member');
    Route::get('/members/{member}', [MemberController::class, 'show'])->whereNumber('member')->name('members.show');

    Route::get('/guide', GuideController::class)->name('guide');

    Route::get('/settings', [SettingsController::class, 'show'])->name('settings');
    Route::patch('/settings/profile', [SettingsController::class, 'profile'])->name('settings.profile');
    Route::put('/settings/password', [SettingsController::class, 'password'])->name('settings.password');
    Route::patch('/settings/preferences', [SettingsController::class, 'preferences'])->name('settings.preferences');
});

// ---- Master data and users (role: super admin and above) -------------------------
Route::middleware(['auth', 'role:super'])->group(function () {
    Route::prefix('master')->name('master.')->group(function () {
        Route::resource('kotas', KotaController::class)->only(['index', 'store', 'update', 'destroy']);
        Route::resource('groups', GroupController::class)->only(['index', 'store', 'update', 'destroy']);
        Route::resource('viharas', ViharaController::class)->only(['index', 'store', 'update', 'destroy']);
        Route::resource('panditas', PanditaController::class)->only(['index', 'store', 'update', 'destroy']);
    });

    Route::get('/members/archive', [MemberArchiveController::class, 'index'])->name('members.archive');
    Route::post('/members/{id}/restore', [MemberArchiveController::class, 'restore'])->whereNumber('id')->name('members.restore');

    Route::resource('users', UserController::class)->only(['index', 'store', 'update', 'destroy']);
    Route::post('/users/{user}/send-reset', [UserController::class, 'sendReset'])->name('users.send-reset');

});

// ---- Import: developer only -------------------------------------------------------------
Route::middleware(['auth', 'role:developer'])->delete('/members/{id}/purge', [MemberArchiveController::class, 'purge'])->whereNumber('id')->name('members.purge');

Route::middleware(['auth', 'role:developer'])->prefix('import')->name('import.')->group(function () {
    Route::get('/', [ImportController::class, 'index'])->name('index');
    Route::get('/template', [ImportController::class, 'template'])->name('template');
    Route::post('/upload', [ImportController::class, 'chunk'])->name('chunk');
    Route::post('/upload/finish', [ImportController::class, 'finish'])->name('finish');
    Route::post('/spreadsheet', [ImportController::class, 'spreadsheet'])->name('spreadsheet');
    Route::post('/legacy', [ImportController::class, 'legacy'])->name('legacy');
});
