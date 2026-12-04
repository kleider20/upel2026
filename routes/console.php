<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

Schedule::command('news:prune')->dailyAt('02:00');
Schedule::command('db:health-check')->everyFiveMinutes()->withoutOverlapping();
Schedule::command('db:backup')->hourly()->withoutOverlapping();
Schedule::command('documents:purge-papelera')->dailyAt('03:00')->withoutOverlapping();
