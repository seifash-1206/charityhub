<?php

namespace App\Providers;

use App\CampaignPolicy;
use App\CertificatePolicy;
use App\DonationPolicy;
use App\DonationService;
use App\ImpactReportPolicy;
use App\Models\Campaign;
use App\Models\Certificate;
use App\Models\Donation;
use App\Models\ImpactReport;
use App\Models\Subscription;
use App\PaymentService;
use App\PaymentServiceInterface;
use App\StripePaymentDriver;
use App\PayMobPaymentDriver;
use App\SubscriptionPolicy;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->bind(PaymentServiceInterface::class, PaymentService::class);
        $this->app->singleton(StripePaymentDriver::class, fn() => new StripePaymentDriver());
        $this->app->singleton(PayMobPaymentDriver::class, fn() => new PayMobPaymentDriver());
        $this->app->singleton(DonationService::class, fn() => new DonationService());
    }

    public function boot(): void
    {
        $this->registerPolicies();
    }

    protected function registerPolicies(): void
    {
        $this->app['auth']->policy(Campaign::class, CampaignPolicy::class);
        $this->app['auth']->policy(Donation::class, DonationPolicy::class);
        $this->app['auth']->policy(Subscription::class, SubscriptionPolicy::class);
        $this->app['auth']->policy(Certificate::class, CertificatePolicy::class);
        $this->app['auth']->policy(ImpactReport::class, ImpactReportPolicy::class);
    }
}
