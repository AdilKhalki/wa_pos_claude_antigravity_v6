<?php

namespace App\Providers;

use App\Events\BonLivraisonValide;
use App\Events\BonReceptionValide;
use App\Listeners\UpdateStockOnBLValidated;
use App\Listeners\UpdateStockOnBRValidated;
use App\Services\BonLivraisonService;
use App\Services\DocumentNumerotationService;
use App\Services\FactureClientService;
use App\Services\ReglementClientService;
use App\Services\StockService;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\Date;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\ServiceProvider;
use Illuminate\Validation\Rules\Password;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->singleton(DocumentNumerotationService::class);
        $this->app->singleton(StockService::class);
        $this->app->singleton(BonLivraisonService::class);
        $this->app->singleton(FactureClientService::class);
        $this->app->singleton(ReglementClientService::class);
    }

    public function boot(): void
    {
        $this->configureDefaults();
        $this->registerEventListeners();
    }

    protected function registerEventListeners(): void
    {
        Event::listen(BonLivraisonValide::class, UpdateStockOnBLValidated::class);
        Event::listen(BonReceptionValide::class, UpdateStockOnBRValidated::class);
    }

    protected function configureDefaults(): void
    {
        Date::use(CarbonImmutable::class);

        DB::prohibitDestructiveCommands(app()->isProduction());

        Password::defaults(fn (): ?Password => app()->isProduction()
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
