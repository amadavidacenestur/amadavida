<?php

use App\Enums\UserRole;
use App\Http\Controllers\AccountInvitationController;
use App\Http\Controllers\AppointmentController;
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

    Route::middleware(RequireUserRole::class.':'.UserRole::Applicant->value)->group(function () {
        Route::get('citas', [AppointmentController::class, 'index'])->name('agenda.appointments');
        Route::post('citas', [AppointmentController::class, 'store'])->name('agenda.storeAppointment');
    });

    Route::middleware(RequireUserRole::class.':'.UserRole::Professional->value.','.UserRole::Assistant->value)->group(function () {
        Route::get('agenda/citas', [AppointmentController::class, 'index'])->name('agenda.internalAppointments');
        Route::post('agenda/citas', [AppointmentController::class, 'store'])->name('agenda.storeInternalAppointment');
    });

    Route::prefix('agenda')
        ->middleware(RequireUserRole::class.':'.UserRole::Professional->value)
        ->group(function () {
            Route::get('/', [AvailabilityController::class, 'calendar'])->name('agenda.calendar');
            Route::get('registros', [AppointmentController::class, 'calendar'])->name('agenda.calendarAppointments');
            Route::get('disponibilidad', [AvailabilityController::class, 'index'])->name('agenda.availability');
            Route::put('disponibilidad', [AvailabilityController::class, 'update'])->name('agenda.updateAvailability');
        });

    Route::get('pagos', [AppointmentController::class, 'index'])
        ->middleware(RequireUserRole::class.':'.UserRole::Assistant->value)
        ->name('agenda.payments');

    Route::middleware(RequireUserRole::class.':'.UserRole::Assistant->value)->group(function () {
        Route::patch('agenda/citas/{appointment}/pago', [AppointmentController::class, 'verifyPayment'])->name('agenda.verifyPayment');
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
