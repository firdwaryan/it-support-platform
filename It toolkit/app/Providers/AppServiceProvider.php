<?php

namespace App\Providers;

use App\Models\AppSetting;
use App\Support\ToolkitRegistry;
use Illuminate\Support\Facades\View;
use Illuminate\Support\ServiceProvider;
use Illuminate\View\View as BladeView;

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
        $configuredTimezone = AppSetting::getValue('timezone');
        if ($configuredTimezone !== null && array_key_exists($configuredTimezone, AppSetting::TIMEZONES)) {
            config()->set('app.timezone', $configuredTimezone);
            date_default_timezone_set($configuredTimezone);
        }

        View::composer('layouts.app', function (BladeView $view): void {
            $registry = app(ToolkitRegistry::class);

            if (! $view->offsetExists('appName')) {
                $view->with('appName', $registry->appName());
            }

            if (! $view->offsetExists('userName')) {
                $view->with('userName', $registry->userName());
            }
        });
    }
}
