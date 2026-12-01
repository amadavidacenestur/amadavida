<?php

use App\Enums\UserRole;
use App\Http\Controllers\AccountInvitationController;
use App\Http\Controllers\AvailabilityController;
use App\Http\Controllers\StaffAccountController;
use App\Http\Middleware\RequireUserRole;
use Illuminate\Support\Facades\Route;

Route::inertia('/', 'Welcome')->name('home');

Route::middleware(['guest', 'signed'])->group(function () {
    Route::get('cuentas/activar/{user}', [AccountInvitationController::class, 'show'])
        ->name('account-invitation.show');
    Route::post('cuentas/activar/{user}', [AccountInvitationController::class, 'store'])
        ->middleware('throttle:6,1')
        ->name('account-invitation.store');
});

Route::middleware(['auth', 'verified'])->group(function () {
    Route::inertia('dashboard', 'Dashboard')->name('dashboard');

    Route::inertia('citas', 'AgendaArea', ['title' => 'Mis citas'])
        ->middleware(RequireUserRole::class.':'.UserRole::Applicant->value)
        ->name('agenda.appointments');

    Route::prefix('agenda')
        ->middleware(RequireUserRole::class.':'.UserRole::Professional->value)
        ->group(function () {
            Route::get('/', [AvailabilityController::class, 'calendar'])->name('agenda.calendar');
            Route::get('disponibilidad', [AvailabilityController::class, 'index'])->name('agenda.availability');
            Route::put('disponibilidad', [AvailabilityController::class, 'update'])->name('agenda.updateAvailability');
        });

    Route::inertia('pagos', 'AgendaArea', ['title' => 'Verificación de pagos'])
        ->middleware(RequireUserRole::class.':'.UserRole::Assistant->value)
        ->name('agenda.payments');

    Route::middleware(RequireUserRole::class.':'.UserRole::Assistant->value)->group(function () {
        Route::get('clientes', [StaffAccountController::class, 'clients'])->name('staff.clients');
        Route::get('profesionales', [StaffAccountController::class, 'professionals'])->name('staff.professionals');
    });

    Route::middleware(RequireUserRole::class.':'.UserRole::Administrator->value.','.UserRole::Assistant->value)
        ->group(function () {
            Route::get('cuentas/crear', [StaffAccountController::class, 'create'])->name('staff.create');
            Route::post('cuentas', [StaffAccountController::class, 'store'])->name('staff.store');
        });
});

require __DIR__.'/settings.php';
