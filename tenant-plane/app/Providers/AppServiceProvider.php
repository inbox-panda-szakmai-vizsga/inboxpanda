<?php

namespace App\Providers;

use App\Casts\StringArray;
use App\Enums\SenderType;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Database\Eloquent\Relations\Relation;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Database\Schema\ColumnDefinition;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\ServiceProvider;
use Laravel\Sanctum\Sanctum;
use Symfony\Component\HttpFoundation\Response;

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
        Relation::enforceMorphMap(SenderType::morphMap());

        $this->disableSanctumTokens();

        $this->registerBlueprintMacros();

        $this->registerRateLimits();
    }

    /**
     * Authentication is cookie-only, so Sanctum must never look up bearer
     * tokens (there is no personal_access_tokens table).
     */
    protected function disableSanctumTokens(): void
    {
        Sanctum::getAccessTokenFromRequestUsing(fn (): ?string => null);
    }

    /**
     * Register schema builder helpers shared by the migrations.
     */
    protected function registerBlueprintMacros(): void
    {
        /**
         * A PostgreSQL `varchar(n)[]` column. Pair it with the {@see StringArray} cast on the model.
         * Falls back to `text` on other drivers, such as the SQLite database used by the tests.
         */
        Blueprint::macro('stringArray', function (string $column, int $length = 255): ColumnDefinition {
            /** @var Blueprint $this */
            return $this->rawColumn($column, $this->connection->getDriverName() === 'pgsql' ? "varchar({$length})[]" : 'text');
        });
    }

    protected function registerRateLimits(): void
    {
        RateLimiter::for('global', function (Request $request) {
            return Limit::perMinute(60)->by($request->ip());
        });

        RateLimiter::for('customer-otp', function (Request $request) {
            $email = $request->input('email');
            $email = \is_string($email) ? mb_strtolower($email) : '';

            return Limit::perMinutes(10, 5)->by("{$request->getHost()}|{$email}");
        });

        RateLimiter::for('failed-attempts', function (Request $request) {
            $key = "{$request->route()->getName()}|{$request->ip()}";

            return Limit::perMinute(10)->by($key)->after(
                fn (Response $response): bool => \in_array($response->getStatusCode(), [401, 403, 404, 422])
            );
        });
    }
}
