<?php

use App\Services\BlacklistEngine;
use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

// INotificationService.checkInactivity() run automatically - SDD 5.3.3
Schedule::call(fn () => app(BlacklistEngine::class)->checkInactivity())
    ->daily()
    ->name('forum:check-inactivity');

// Naturally expired blacklists are lifted daily
Schedule::call(fn () => app(BlacklistEngine::class)->reinstateExpired())
    ->daily()
    ->name('forum:reinstate-expired');
