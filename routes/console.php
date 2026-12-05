<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;
use App\Jobs\BlingSyncJob;
use App\Jobs\RefreshBlingTokensJob;
use App\Jobs\SendHourlyStatsJob;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

// Schedule incremental Bling order sync every 2 hours via queue
Schedule::job(new BlingSyncJob)->everyTwoHours()->withoutOverlapping();

// Schedule automatic Bling token refresh every 4 hours
Schedule::job(new RefreshBlingTokensJob)->everyFourHours();

// Schedule hourly stats request
Schedule::job(new SendHourlyStatsJob)->hourly();
