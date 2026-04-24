<?php

namespace App\Providers;

use App\Services\ExcelImportService;
use App\Services\NotificationService;
use App\Services\OtpService;
use App\Services\TranscriptService;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->singleton(OtpService::class);
        $this->app->singleton(NotificationService::class);
        $this->app->singleton(ExcelImportService::class);
        $this->app->singleton(TranscriptService::class);
    }

    public function boot(): void {}
}