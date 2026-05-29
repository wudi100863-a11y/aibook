<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use App\Services\AiStaleJobService;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

Artisan::command('ai-jobs:expire-stale {--minutes=10}', function (AiStaleJobService $staleJobs): int {
    $minutes = max(1, (int) $this->option('minutes'));
    $expired = $staleJobs->expire($minutes);

    $this->info("Expired {$expired} stale AI job(s).");

    return self::SUCCESS;
})->purpose('Fail stale queued or running AI jobs and refund their reserved quota');
