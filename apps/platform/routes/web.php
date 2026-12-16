<?php

use App\Enums\UserRole;
use App\Http\Controllers\AccountInvitationController;
use App\Http\Controllers\ActivityAssignmentController;
use App\Http\Controllers\AdminUserController;
use App\Http\Controllers\AppointmentAttendanceController;
use App\Http\Controllers\AppointmentChangeController;
use App\Http\Controllers\AppointmentController;
use App\Http\Controllers\AppointmentTransferController;
use App\Http\Controllers\AvailabilityController;
use App\Http\Controllers\CalendarBlockController;
use App\Http\Controllers\CarePackagePaymentController;
use App\Http\Controllers\ClinicalRecordController;
use App\Http\Controllers\ConsentController;
use App\Http\Controllers\IntakeRequestController;
use App\Http\Controllers\PatientBillingController;
use App\Http\Controllers\PayPalAppointmentController;
use App\Http\Controllers\PlatformNotificationController;
use App\Http\Controllers\StaffAccountController;
use App\Http\Controllers\TherapeuticActivityCatalogController;
use App\Http\Controllers\TherapeuticActivityController;
use App\Http\Middleware\RequireUserRole;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

Route::get('service-worker.js', function () {
    $worker = public_path('build/service-worker.js');
    abort_unless(is_file($worker), 404);

    return response()->file($worker, [
        'Content-Type' => 'text/javascript; charset=UTF-8',
        'Cache-Control' => 'no-cache, private',
    ]);
})->withoutMiddleware('web')->name('pwa.worker');

Route::get('/', fn (Request $request) => to_route($request->user() === null ? 'login' : 'dashboard'))->name('home');

Route::post('pagos/paypal/webhook', [PayPalAppointmentController::class, 'webhook'])
    ->withoutMiddleware('web')->name('agenda.paypalWebhook');

Route::get('register', fn () => to_route('intake.create'));

Route::get('primer-contacto', [IntakeRequestController::class, 'create'])->name('intake.create');
Route::post('primer-contacto', [IntakeRequestController::class, 'store'])
    ->middleware('throttle:5,1')
    ->name('intake.store');

Route::middleware(['guest', 'signed'])->group(function () {
    Route::get('cuentas/activar/{user}', [AccountInvitationController::class, 'show'])
        ->name('account-invitation.show');
    Route::post('cuentas/activar/{user}', [AccountInvitationController::class, 'store'])
        ->middleware('throttle:6,1')
        ->name('account-invitation.store');
});

Route::middleware(['auth', 'verified'])->group(function () {
    Route::get('citas/{appointment}/horarios-de-cambio', [AppointmentChangeController::class, 'slots'])->name('agenda.changeSlots');
    Route::patch('citas/{appointment}/cambio', [AppointmentChangeController::class, 'update'])->name('agenda.changeAppointment');
    Route::post('paquetes/{carePackage}/abonos', [CarePackagePaymentController::class, 'store'])->name('carePackages.payments.store');
    Route::get('paquetes/{carePackage}/abonos/{payment}/comprobante', [CarePackagePaymentController::class, 'receipt'])->name('carePackages.payments.receipt');
    Route::patch('paquetes/{carePackage}/abonos/{payment}', [CarePackagePaymentController::class, 'confirm'])->name('carePackages.payments.confirm');
    Route::post('paquetes/{carePackage}/paypal', [CarePackagePaymentController::class, 'paypal'])->middleware('throttle:12,1')->name('carePackages.payments.paypal');
    Route::get('paquetes/abonos/{payment}/paypal/retorno', [CarePackagePaymentController::class, 'paypalReturn'])->middleware('throttle:12,1')->name('carePackages.payments.paypalReturn');
    Route::patch('paquetes/abonos/{payment}/paypal/cancelar', [CarePackagePaymentController::class, 'paypalCancel'])->name('carePackages.payments.paypalCancel');
    Route::get('mis-actividades', [TherapeuticActivityController::class, 'own'])->name('therapeuticActivities.own');
    Route::get('actividades/{activity}/archivos/{file}', [TherapeuticActivityController::class, 'download'])->name('therapeuticActivities.download');
    Route::patch('mis-actividades/{activity}', [TherapeuticActivityController::class, 'update'])->name('therapeuticActivities.update');
    Route::get('pacientes/{patient}/actividades', [TherapeuticActivityController::class, 'patient'])->name('therapeuticActivities.patient');
    Route::get('pacientes/{patient}/actividades/asignar', [ActivityAssignmentController::class, 'patient'])->name('therapeuticActivities.assign');
    Route::post('pacientes/{patient}/actividades', [TherapeuticActivityController::class, 'store'])->name('therapeuticActivities.store');
    Route::post('pacientes/{patient}/actividades/lote', [TherapeuticActivityController::class, 'storeBatch'])->name('therapeuticActivities.storeBatch');
    Route::patch('pacientes/{patient}/actividades/{activity}/revision', [TherapeuticActivityController::class, 'review'])->name('therapeuticActivities.review');
    Route::middleware(RequireUserRole::class.':'.UserRole::Professional->value.','.UserRole::Administrator->value)
        ->prefix('catalogo-actividades')->name('therapeuticActivityCatalog.')->group(function () {
            Route::get('/', [TherapeuticActivityCatalogController::class, 'index'])->name('index');
            Route::get('/asignar', [ActivityAssignmentController::class, 'catalog'])->name('assign');
            Route::post('/', [TherapeuticActivityCatalogController::class, 'store'])->name('store');
            Route::post('/protocolos', [TherapeuticActivityCatalogController::class, 'storeProtocol'])->name('storeProtocol');
            Route::get('/{template}/vista-rapida', [TherapeuticActivityCatalogController::class, 'preview'])->name('preview');
            Route::post('/{template}/duplicar', [TherapeuticActivityCatalogController::class, 'duplicate'])->name('duplicate');
            Route::delete('/{template}', [TherapeuticActivityCatalogController::class, 'destroy'])->name('destroy');
            Route::patch('/{template}', [TherapeuticActivityCatalogController::class, 'update'])->name('update');
            Route::patch('/{template}/categoria', [TherapeuticActivityCatalogController::class, 'updateCategory'])->name('updateCategory');
            Route::get('/{template}/archivos/{file}', [TherapeuticActivityCatalogController::class, 'download'])->name('download');
        });

    Route::get('mis-pagos', [PatientBillingController::class, 'own'])->name('patientBilling.own');
    Route::get('clientes/{patient}/pagos', [PatientBillingController::class, 'forPatient'])->name('patientBilling.forPatient');
    Route::get('dashboard', [AppointmentController::class, 'dashboard'])->name('dashboard');

    Route::middleware(RequireUserRole::class.':'.UserRole::Professional->value)
        ->prefix('pacientes')->name('clinicalRecords.')->group(function () {
            Route::get('/', [ClinicalRecordController::class, 'index'])->name('index');
            Route::get('/{patient}', [ClinicalRecordController::class, 'show'])->name('show');
            Route::put('/{patient}/secciones/{section}', [ClinicalRecordController::class, 'update'])->name('update');
            Route::patch('/{patient}/derivacion', [AppointmentController::class, 'referPatient'])->name('refer');
            Route::post('/{patient}/paquetes', [ClinicalRecordController::class, 'storeCarePackage'])->name('storeCarePackage');
            Route::patch('/{patient}/paquetes/{carePackage}/vigencia', [ClinicalRecordController::class, 'extendCarePackage'])->name('extendCarePackage');
            Route::post('/{patient}/notas', [ClinicalRecordController::class, 'storeNote'])->name('storeNote');
        });

    Route::prefix('consentimientos')->name('consents.')->group(function () {
        Route::get('/', [ConsentController::class, 'index'])->name('index');
        Route::post('/', [ConsentController::class, 'store'])->name('store');
        Route::get('/{consent}', [ConsentController::class, 'show'])->name('show');
        Route::patch('/{consent}/revision', [ConsentController::class, 'review'])->name('review');
        Route::post('/{consent}/solicitar-de-nuevo', [ConsentController::class, 'requestAgain'])->name('requestAgain');
        Route::get('/{consent}/formulario', [ConsentController::class, 'template'])->name('template');
        Route::post('/{consent}/entrega', [ConsentController::class, 'submit'])->middleware('throttle:12,1')->name('submit');
        Route::get('/{consent}/vista-previa', [ConsentController::class, 'preview'])->name('preview');
        Route::get('/{consent}/firmado', [ConsentController::class, 'signed'])->name('signed');
    });

    Route::middleware(RequireUserRole::class.':'.UserRole::Administrator->value)
        ->prefix('administracion/usuarios')->name('admin.users.')->group(function () {
            Route::get('/', [AdminUserController::class, 'index'])->name('index');
            Route::get('/{user}', [AdminUserController::class, 'show'])->name('show');
            Route::patch('/{user}/autenticacion', [AdminUserController::class, 'resetAuthentication'])
                ->middleware('throttle:12,1')->name('resetAuthentication');
        });

    Route::get('settings/notifications', [PlatformNotificationController::class, 'settings'])->name('notifications.settings');
    Route::post('settings/notifications/device', [PlatformNotificationController::class, 'subscribe'])->middleware('throttle:12,1')->name('notifications.subscribe');
    Route::post('settings/notifications/test', [PlatformNotificationController::class, 'testPush'])->middleware('throttle:3,1')->name('notifications.testPush');
    Route::delete('settings/notifications/device', [PlatformNotificationController::class, 'unsubscribe'])->name('notifications.unsubscribe');

    Route::middleware(RequireUserRole::class.':'.UserRole::Applicant->value)->group(function () {
        Route::get('citas', [AppointmentController::class, 'index'])->name('agenda.appointments');
        Route::get('citas/{appointment}', [AppointmentController::class, 'show'])->name('agenda.showAppointment');
        Route::post('citas', [AppointmentController::class, 'store'])->name('agenda.storeAppointment');
        Route::post('citas/{appointment}/paypal', [PayPalAppointmentController::class, 'start'])->middleware('throttle:12,1')->name('agenda.paypalStart');
        Route::get('citas/{appointment}/paypal/retorno', [PayPalAppointmentController::class, 'returned'])->name('agenda.paypalReturn');
        Route::post('citas/{appointment}/paypal/captura', [PayPalAppointmentController::class, 'capture'])->middleware('throttle:12,1')->name('agenda.paypalCapture');
    });

    Route::middleware(RequireUserRole::class.':'.UserRole::Professional->value.','.UserRole::Assistant->value)->group(function () {
        Route::get('agenda/citas', [AppointmentController::class, 'index'])->name('agenda.internalAppointments');
        Route::get('agenda/citas/{appointment}', [AppointmentController::class, 'show'])->name('agenda.showInternalAppointment');
        Route::post('agenda/citas', [AppointmentController::class, 'store'])->name('agenda.storeInternalAppointment');
    });

    Route::middleware(RequireUserRole::class.':'.UserRole::Applicant->value.','.UserRole::Assistant->value)->group(function () {
        Route::post('citas/{appointment}/transferencia', [AppointmentTransferController::class, 'store'])->name('agenda.storeTransfer');
        Route::get('citas/{appointment}/comprobante', [AppointmentTransferController::class, 'preview'])->name('agenda.previewReceipt');
    });

    Route::prefix('agenda')
        ->middleware(RequireUserRole::class.':'.UserRole::Professional->value)
        ->group(function () {
            Route::get('/', [AvailabilityController::class, 'calendar'])->name('agenda.calendar');
            Route::put('citas/{appointment}/ficha/{section}', [ClinicalRecordController::class, 'updateFromAppointment'])->name('agenda.updateClinicalSection');
            Route::patch('citas/{appointment}/asistencia', [AppointmentAttendanceController::class, 'update'])->name('agenda.recordAttendance');
            Route::post('citas/{appointment}/evolucion', [ClinicalRecordController::class, 'storeAppointmentNote'])->name('agenda.storeClinicalNote');
            Route::post('citas/{appointment}/perfil-paciente', [IntakeRequestController::class, 'createClientFromInterview'])->name('agenda.createPatientFromInterview');
            Route::post('citas/{appointment}/conclusion-entrevista', [AppointmentController::class, 'concludeInterview'])->name('agenda.concludeInterview');
            Route::patch('citas/{appointment}/derivacion', [AppointmentController::class, 'refer'])->name('agenda.referClient');
            Route::get('bloqueos', [CalendarBlockController::class, 'index'])->name('agenda.calendarBlocks');
            Route::post('bloqueos', [CalendarBlockController::class, 'store'])->name('agenda.storeCalendarBlock');
            Route::delete('bloqueos/{calendarBlock}', [CalendarBlockController::class, 'destroy'])->name('agenda.destroyCalendarBlock');
            Route::get('registros', [AppointmentController::class, 'calendar'])->name('agenda.calendarAppointments');
            Route::get('disponibilidad', [AvailabilityController::class, 'index'])->name('agenda.availability');
            Route::put('disponibilidad', [AvailabilityController::class, 'update'])->name('agenda.updateAvailability');
        });

    Route::get('pagos', [AppointmentController::class, 'index'])
        ->middleware(RequireUserRole::class.':'.UserRole::Assistant->value)
        ->name('agenda.payments');

    Route::middleware(RequireUserRole::class.':'.UserRole::Assistant->value.','.UserRole::Professional->value.','.UserRole::Applicant->value)->group(function () {
        Route::get('notificaciones', [PlatformNotificationController::class, 'index'])->name('notifications.index');
        Route::patch('notificaciones/leer', [PlatformNotificationController::class, 'readAll'])->name('notifications.readAll');
        Route::patch('notificaciones/{notification}/abrir', [PlatformNotificationController::class, 'open'])->whereUuid('notification')->name('notifications.open');
    });

    Route::middleware(RequireUserRole::class.':'.UserRole::Assistant->value)->group(function () {
        Route::get('agenda/citas/{appointment}/pago', [AppointmentTransferController::class, 'details'])->name('agenda.transferDetails');
        Route::patch('agenda/citas/{appointment}/pago', [AppointmentController::class, 'verifyPayment'])->name('agenda.verifyPayment');
        Route::patch('solicitudes/{intakeRequest}/descartar', [IntakeRequestController::class, 'discard'])->name('intake.discard');
        Route::post('solicitudes/{intakeRequest}/cliente', [IntakeRequestController::class, 'createClient'])->name('intake.createClient');
        Route::get('solicitudes/{intakeRequest}/motivo', [IntakeRequestController::class, 'showReason'])->name('intake.showReason');
        Route::get('solicitudes/{intakeRequest}', [IntakeRequestController::class, 'show'])->name('intake.show');
        Route::get('solicitudes', [IntakeRequestController::class, 'index'])->name('intake.index');
        Route::get('clientes', [StaffAccountController::class, 'clients'])->name('staff.clients');
        Route::put('clientes/{user}/identificacion', [StaffAccountController::class, 'updateClientIdentification'])->name('staff.updateClientIdentification');
        Route::get('clientes/{user}', [StaffAccountController::class, 'showClient'])->name('staff.showClient');
        Route::get('profesionales/{user}', [StaffAccountController::class, 'showProfessional'])->name('staff.showProfessional');
        Route::get('profesionales', [StaffAccountController::class, 'professionals'])->name('staff.professionals');
    });

    Route::middleware(RequireUserRole::class.':'.UserRole::Administrator->value.','.UserRole::Assistant->value)
        ->group(function () {
            Route::get('cuentas/crear', [StaffAccountController::class, 'create'])->name('staff.create');
            Route::post('cuentas', [StaffAccountController::class, 'store'])->name('staff.store');
        });
});

require __DIR__.'/settings.php';
