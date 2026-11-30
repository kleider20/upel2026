<?php

namespace App\Services;

use App\Models\SystemSetting;

class SetupStatusService
{
    public function isConfigured(): bool
    {
        return (bool) SystemSetting::get('setup_configured', false);
    }

    public function markAsConfigured(): void
    {
        SystemSetting::set('setup_configured', true, 'setup');
    }

    public function markAsUnconfigured(): void
    {
        SystemSetting::set('setup_configured', false, 'setup');
    }
}
