<?php

namespace App\Providers;

use Illuminate\Support\ServiceProvider;

// Services
use App\Services\DonationService;
use App\Services\PaymentService;
use App\Services\PaymentServiceInterface;
use App\Services\StripePaymentDriver;
use App\Services\PayMobPaymentDriver;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register application services.
     */
    public function register(): void
    {
        // Bind interface to implementation
        $this->app->bind(PaymentServiceInterface::class, PaymentService::class);

        // Payment drivers
        $this->app->singleton(StripePaymentDriver::class, function ($app) {
            return new StripePaymentDriver();
        });

        $this->app->singleton(PayMobPaymentDriver::class, function ($app) {
            return new PayMobPaymentDriver();
        });

        // Business services
        $this->app->singleton(DonationService::class, function ($app) {
            return new DonationService();
        });
    }

    /**
     * Bootstrap application services.
     */
    public function boot(): void
    {
        // Keep this clean — no policy logic here
    }
}