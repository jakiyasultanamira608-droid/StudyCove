<?php

namespace App\Providers;

use Illuminate\Foundation\DevCommands;
use Illuminate\Pagination\Paginator;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        //
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        Paginator::useBootstrapFive();

        // `composer run dev` also runs the scheduler, so assignment reminders are sent while developing.
        DevCommands::artisan('schedule:work', 'scheduler');
    }
}
