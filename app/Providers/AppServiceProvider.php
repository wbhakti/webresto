<?php

namespace App\Providers;

use Illuminate\Support\ServiceProvider;
use Illuminate\Support\Facades\View;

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
    public function boot()
    {
        View::composer('home-page.layouts.app-home', function ($view) {

            $cart = session('cart', []);

            $cartCount = collect($cart)->sum(function ($item) {
                return (int) ($item['quantity'] ?? 0);
            });

            $view->with('cartCount', $cartCount);
        });
    }
}
