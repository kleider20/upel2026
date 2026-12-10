<?php

use App\Models\SystemSetting;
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

// EN: Permanent purge of expired backup trash entries (15/30-day retention).
// ES: Purga permanente de respaldos vencidos en papelera (retención de 15/30 días).
Schedule::command('backups:purge-trash')->dailyAt('04:00')->withoutOverlapping();

// EN: Legacy Spatie backup schedules kept for compatibility.
// ES: Tareas legadas de Spatie se mantienen por compatibilidad.
Schedule::command('backup:clean')->dailyAt('01:00')->withoutOverlapping();
Schedule::command('backup:monitor')->dailyAt('02:30')->withoutOverlapping();

// EN: Managed DB backup schedule (configured from admin UI).
// ES: Programación administrada de respaldos BD (configurada desde la UI admin).
try {
    $backupEnabled = filter_var(SystemSetting::get('backup_auto_enabled', 'false'), FILTER_VALIDATE_BOOLEAN);
    $backupTime = (string) SystemSetting::get('backup_time', '02:00');
    $backupFrequency = (string) SystemSetting::get('backup_frequency', 'daily');
    $backupFiles = (string) SystemSetting::get('backup_auto_files', 'both');
    if (preg_match('/^\d{2}:\d{2}$/', $backupTime) !== 1) {
        $backupTime = '02:00';
    }

    $types = ['database'];
    if ($backupFiles === 'both' || $backupFiles === 'all') {
        $types = ['database', 'files_private', 'files_public'];
    } elseif ($backupFiles === 'private') {
        $types = ['database', 'files_private'];
    } elseif ($backupFiles === 'public') {
        $types = ['database', 'files_public'];
    }

    foreach ($types as $type) {
        $backupSchedule = Schedule::command("backups:run --automatic --type={$type}")->withoutOverlapping();
        if ($backupEnabled) {
            match ($backupFrequency) {
                'weekly' => $backupSchedule->weeklyOn(1, $backupTime),
                'monthly' => $backupSchedule->monthlyOn(1, $backupTime),
                default => $backupSchedule->dailyAt($backupTime),
            };
        }
    }
} catch (Throwable) {
    // EN: Settings table may be unavailable during bootstrap.
    // ES: La tabla de settings puede no estar disponible durante bootstrap.
}
