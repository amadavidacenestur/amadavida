<?php

use App\Services\CarePackageValidity;
use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

Artisan::command('care-packages:process-validity', function (): void {
    app(CarePackageValidity::class)->process();
})->purpose('Procesar vencimientos y recordatorios de paquetes')->everyMinute();
