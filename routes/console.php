<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;
use Illuminate\Support\Facades\Log;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

Schedule::command('mrtg:scrape --all')
    ->everyFiveMinutes()
    ->withoutOverlapping()
    ->runInBackground()
    ->onSuccess(function () {
        Log::info('MRTG scraping completed successfully');
    })
    ->onFailure(function () {
        Log::error('MRTG scraping failed');
    });

Schedule::command('mrtg:scrape --all')
    ->everyTenMinutes()
    ->name('mrtg-scraper-backup')
    ->withoutOverlapping();