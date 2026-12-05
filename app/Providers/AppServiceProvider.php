<?php

namespace App\Providers;

use App\Services\Sheets\GoogleSheetsClient;
use App\Services\Sheets\SheetsClient;
use Carbon\CarbonImmutable;
use Google\Client as GoogleClient;
use Google\Service\Sheets;
use Illuminate\Support\Facades\Date;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\ServiceProvider;
use Illuminate\Validation\Rules\Password;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        $this->app->singleton(
            SheetsClient::class,
            fn (): SheetsClient => new GoogleSheetsClient(fn (): Sheets => new Sheets($this->makeGoogleClient())),
        );
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        $this->configureDefaults();
    }

    /**
     * Build a Google API client authenticated with the service account key.
     */
    protected function makeGoogleClient(): GoogleClient
    {
        $client = new GoogleClient;
        $client->setApplicationName(config('app.name'));
        $client->setScopes([Sheets::SPREADSHEETS_READONLY]);
        $client->setAuthConfig(config('services.google_sheets.credentials'));

        return $client;
    }

    /**
     * Configure default behaviors for production-ready applications.
     */
    protected function configureDefaults(): void
    {
        Date::use(CarbonImmutable::class);

        DB::prohibitDestructiveCommands(
            app()->isProduction(),
        );

        Password::defaults(static fn (): ?Password => app()->isProduction()
            ? Password::min(12)
                ->mixedCase()
                ->letters()
                ->numbers()
                ->symbols()
                ->uncompromised()
            : null,
        );
    }
}
