<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

Artisan::command('yap:unlock-admin-ip', function () {
    \App\Models\SiteSetting::setValue('admin_ip_allowlist_enabled', '0');
    \App\Models\SecurityLog::record('security_change', 'warning', [
        'action' => 'cli_unlock_admin_ip_allowlist',
    ]);
    $this->info('Admin IP allowlist has been disabled. You can now access the admin login from any IP.');
})->purpose('Emergency unlock: disable the Admin IP allowlist restriction');
