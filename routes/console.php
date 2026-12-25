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

Artisan::command('documents:migrate-legacy', function () {
    $iso22000 = app(\App\Support\Iso22000DocumentMigrator::class)->migrate();
    $iso27001 = app(\App\Support\Iso27001DocumentMigrator::class)->migrate();
    $this->info("Migrated {$iso22000} ISO 22000 documents and {$iso27001} ISO/IEC 27001 documents. Legacy records were preserved.");
})->purpose('Copy legacy documents into the independent ISO document modules without deleting legacy data');
