<?php

namespace App\Providers;

use Illuminate\Support\Facades\Auth;
use Illuminate\Support\ServiceProvider;
use App\Models\Outlet;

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
        Auth::guard('web')->setRememberDuration((int) config('session.lifetime'));

        view()->composer('*', function ($view) {

            if (request()->user()) {
                $outlets = Outlet::where('owner_id', request()->user()->id)->get();
                $view->with('outlets', $outlets);
            } else {
                $view->with('outlets', collect());
            }
        });
    }
}
