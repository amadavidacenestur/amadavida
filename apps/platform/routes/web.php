<?php

use App\Enums\UserRole;
use App\Http\Middleware\RequireUserRole;
use Illuminate\Support\Facades\Route;

Route::inertia('/', 'Welcome')->name('home');

Route::middleware(['auth', 'verified'])->group(function () {
    Route::inertia('dashboard', 'Dashboard')->name('dashboard');

    Route::inertia('citas', 'AgendaArea', ['title' => 'Mis citas'])
        ->middleware(RequireUserRole::class.':'.UserRole::Applicant->value)
        ->name('agenda.appointments');

    Route::inertia('disponibilidad', 'AgendaArea', ['title' => 'Mi disponibilidad'])
        ->middleware(RequireUserRole::class.':'.UserRole::Professional->value)
        ->name('agenda.availability');

    Route::inertia('pagos', 'AgendaArea', ['title' => 'Verificación de pagos'])
        ->middleware(RequireUserRole::class.':'.UserRole::Assistant->value)
        ->name('agenda.payments');
});

require __DIR__.'/settings.php';
