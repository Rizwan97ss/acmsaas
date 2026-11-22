<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

// School jobs run once per tenant, each inside its own database (see tenants:run).
Schedule::command('tenants:run', ['lms:dispatch'])->everyFiveMinutes()->withoutOverlapping()->onOneServer();
Schedule::command('tenants:run', ['exams:close-overdue'])->everyMinute()->withoutOverlapping()->onOneServer();
