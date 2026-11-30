<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

// (+) CU26: recordatorios de sesiones (requiere el cron de schedule:run en el servidor).
Schedule::command('tutorias:recordatorios')->hourly()->withoutOverlapping();
