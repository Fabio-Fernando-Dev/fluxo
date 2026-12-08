<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

// Contas que aguardam aprovação há mais de 7 dias são apagadas (D66).
// Em produção, o cron chama "php artisan schedule:run" a cada minuto; em
// desenvolvimento, use "php artisan schedule:work".
Schedule::command('fluxo:limpar-pendentes')
    ->dailyAt('03:30')
    ->timezone('America/Sao_Paulo')
    ->withoutOverlapping();
