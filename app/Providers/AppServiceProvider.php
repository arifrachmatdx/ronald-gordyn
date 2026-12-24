<?php

namespace App\Providers;

use App\Models\Customer;
use App\Models\FinishedGoodStock;
use App\Models\Material;
use App\Models\MaterialCategory;
use App\Models\MaterialStock;
use App\Models\MaterialSubCategory;
use App\Models\Supplier;
use App\Models\Unit;
use App\Models\User;
use App\Observers\FinishedGoodStockObserver;
use App\Observers\MasterDataActivityObserver;
use App\Observers\MaterialStockObserver;
use App\Support\NumericFormInput;
use Illuminate\Support\Carbon;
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
        NumericFormInput::registerMacros();

        Carbon::setLocale(config('app.locale'));

        MaterialStock::observe(MaterialStockObserver::class);
        FinishedGoodStock::observe(FinishedGoodStockObserver::class);

        $masterObserver = MasterDataActivityObserver::class;
        Material::observe($masterObserver);
        MaterialCategory::observe($masterObserver);
        MaterialSubCategory::observe($masterObserver);
        Unit::observe($masterObserver);
        Supplier::observe($masterObserver);
        FinishedGoodStock::observe($masterObserver);
        Customer::observe($masterObserver);
        User::observe($masterObserver);
    }
}
