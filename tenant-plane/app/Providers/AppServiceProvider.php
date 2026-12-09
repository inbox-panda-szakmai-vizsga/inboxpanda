<?php

namespace App\Providers;

use App\Casts\StringArray;
use App\Enums\SenderType;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Database\Eloquent\Relations\Relation;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Database\Schema\ColumnDefinition;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Http\Request;
use Illuminate\Support\ServiceProvider;
use Laravel\Sanctum\Sanctum;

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
         */
        Blueprint::macro('stringArray', function (string $column, int $length = 255): ColumnDefinition {
            /** @var Blueprint $this */
            return $this->rawColumn($column, "varchar({$length})[]");
        });
    }

    protected function registerRateLimits(): void
    {
        RateLimiter::for('global', function (Request $request) {
            return Limit::perMinute(60)->by($request->ip());
        });
    }
}
