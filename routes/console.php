<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

Schedule::command('news:prune')->dailyAt('02:00');
Schedule::command('db:health-check')->everyFiveMinutes()->withoutOverlapping();

if (config('database.default') === 'sqlite') {
    Schedule::command('db:backup')->hourly()->withoutOverlapping();
}

Schedule::command('documents:purge-papelera')->dailyAt('03:00')->withoutOverlapping();

Schedule::command('backup:clean')->dailyAt('01:00')->withoutOverlapping();
Schedule::command('backup:run --only-db')->dailyAt('01:30')->withoutOverlapping();
Schedule::command('backup:monitor')->dailyAt('02:30')->withoutOverlapping();
