<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

// Batch-report overage usage to Stripe Billing Meters (no-op when keyless).
Schedule::command('billing:report-usage')->hourly()->withoutOverlapping();
