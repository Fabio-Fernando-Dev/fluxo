<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

// Cópia diária do banco, mantendo 14 dias (D24), às 3 h de Brasília (D75).
// Em produção, o cron chama "php artisan schedule:run" a cada minuto; em
// desenvolvimento, use "php artisan schedule:work".
Schedule::command('fluxo:backup')
    ->dailyAt('03:00')
    ->timezone('America/Sao_Paulo')
    ->withoutOverlapping();

// Contas que aguardam aprovação há mais de 7 dias são apagadas (D66).
Schedule::command('fluxo:limpar-pendentes')
    ->dailyAt('03:30')
    ->timezone('America/Sao_Paulo')
    ->withoutOverlapping();
