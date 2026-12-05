<?php

namespace App\Modules\Integrations\Infrastructure\Providers;

use App\Modules\Integrations\Application\Services\CapabilityScopeMap;
use App\Modules\Integrations\Application\Services\IntegrationCatalog;
use App\Modules\Integrations\Infrastructure\Google\GmailIntegration;
use App\Modules\Integrations\Infrastructure\Google\GoogleAnalyticsIntegration;
use App\Modules\Integrations\Infrastructure\Google\GoogleCalendarIntegration;
use App\Modules\Integrations\Infrastructure\Google\GoogleDocsIntegration;
use App\Modules\Integrations\Infrastructure\Google\GoogleDriveIntegration;
use App\Modules\Integrations\Infrastructure\Google\GoogleFormsIntegration;
use App\Modules\Integrations\Infrastructure\Google\GoogleSheetsIntegration;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\RateLimiter;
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
                new GoogleFormsIntegration,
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

        // Hosted Picker rate limiters.
        //
        // The `by()` value is the identity segment. ThrottleRequests prefixes
        // it with the limiter name, so the final cache key is
        // `<limiter>:<by-value>` (hashed-key mode is not enabled in this app).
        // This gives each endpoint an independent quota per identity.
        //
        // Authenticated endpoints (picker-start, picker-redeem) are keyed by
        // the authenticated user id so a shared IP cannot let one user
        // exhaust another user's quota.
        //
        // Public endpoints (picker-hosted, picker-complete,
        // picker-mobile-callback, picker-mobile-return) are keyed by IP. IP
        // limits are per-IP abuse dampening, NOT distributed-DDoS protection.
        // 300/min is chosen to survive office NATs and mobile CGNATs while
        // still bounding a single-IP script.
        //
        // `/api/picker/complete` is protected by the composite middleware
        // VerifyPickerCompleteOriginAndThrottle, which runs Origin first and
        // only then applies the `picker-complete` limiter. The limiter is
        // registered here so ThrottleRequests can resolve it by name.
        RateLimiter::for('picker-start', fn (Request $r) =>
            Limit::perMinute(10)->by($r->user()->id));

        RateLimiter::for('picker-redeem', fn (Request $r) =>
            Limit::perMinute(20)->by($r->user()->id));

        RateLimiter::for('picker-hosted', fn (Request $r) =>
            Limit::perMinute(300)->by($r->ip()));

        RateLimiter::for('picker-complete', fn (Request $r) =>
            Limit::perMinute(300)->by($r->ip()));

        RateLimiter::for('picker-mobile-callback', fn (Request $r) =>
            Limit::perMinute(300)->by($r->ip()));

        RateLimiter::for('picker-mobile-return', fn (Request $r) =>
            Limit::perMinute(300)->by($r->ip()));

        Route::middleware('api')
            ->group(__DIR__.'/../../Http/Routes/api.php');
    }
}
