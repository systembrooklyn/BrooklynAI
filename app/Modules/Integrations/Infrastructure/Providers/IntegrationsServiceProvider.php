<?php

namespace App\Modules\Integrations\Infrastructure\Providers;

use App\Modules\Integrations\Application\Services\CapabilityScopeMap;
use App\Modules\Integrations\Application\Services\IntegrationCatalog;
use App\Modules\Integrations\Infrastructure\Google\GmailIntegration;
use App\Modules\Integrations\Infrastructure\Google\GoogleAnalyticsIntegration;
use App\Modules\Integrations\Infrastructure\Google\GoogleCalendarIntegration;
use App\Modules\Integrations\Infrastructure\Google\GoogleDocsIntegration;
use App\Modules\Integrations\Infrastructure\Google\GoogleDriveIntegration;
use App\Modules\Integrations\Infrastructure\Google\GoogleSheetsIntegration;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\ServiceProvider;

class IntegrationsServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->singleton(IntegrationCatalog::class, function () {
            return new IntegrationCatalog([
                new GmailIntegration,
                new GoogleCalendarIntegration,
                new GoogleSheetsIntegration,
                new GoogleDriveIntegration,
                new GoogleDocsIntegration,
                new GoogleAnalyticsIntegration,
            ]);
        });

        $this->app->singleton(CapabilityScopeMap::class);

        // Hosted Picker — Task 2.
        // Repository bindings.
        $this->app->bind(
            \App\Modules\Integrations\Core\Repositories\PickerSessionRepository::class,
            \App\Modules\Integrations\Infrastructure\Repositories\EloquentPickerSessionRepository::class,
        );
        $this->app->bind(
            \App\Modules\Integrations\Core\Repositories\PickerTicketRepository::class,
            \App\Modules\Integrations\Infrastructure\Repositories\EloquentPickerTicketRepository::class,
        );
        $this->app->bind(
            \App\Modules\Integrations\Core\Repositories\PickerMobileReturnRepository::class,
            \App\Modules\Integrations\Infrastructure\Repositories\EloquentPickerMobileReturnRepository::class,
        );
    }

    public function boot(): void
    {
        // Required for RefreshDatabase to find the Picker tables
        $this->loadMigrationsFrom(__DIR__ . '/../Database/Migrations');

        $this->loadViewsFrom(__DIR__.'/../../Views', 'integrations');
        $this->loadTranslationsFrom(__DIR__.'/../../Lang', 'integrations');

        Route::middleware('api')
            ->group(__DIR__.'/../../Http/Routes/api.php');
    }
}
