<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

Artisan::command('tasks:sync-notifications', function () {
    app(\App\Support\TaskNotificationService::class)->syncDeadlineNotifications();
    $this->info('Task deadline notifications synced.');
})->purpose('Create in-app notifications for upcoming and overdue tasks');
