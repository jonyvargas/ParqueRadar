<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

// Agendar execução automática de monitoramentos a cada minuto
Schedule::command('monitoramentos:run')
    ->everyMinute()
    ->withoutOverlapping()
    ->runInBackground();

// Agendar expiração de pedidos a cada 5 minutos
Schedule::command('orders:expire')
    ->everyFiveMinutes()
    ->withoutOverlapping();

// Agendar WaitMagic Tick a cada minuto
Schedule::command('waitmagic:tick')
    ->everyMinute()
    ->withoutOverlapping()
    ->runInBackground();

// Agendar envio de alertas a cada 5 minutos
Schedule::command('alertas:enviar')
    ->everyFiveMinutes()
    ->withoutOverlapping()
    ->runInBackground();