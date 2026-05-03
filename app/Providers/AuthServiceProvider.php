<?php

namespace App\Providers;

use App\Policies\CampaignPolicy;
use App\Policies\CertificatePolicy;
use App\Policies\DonationPolicy;
use App\Policies\ImpactReportPolicy;
use App\Policies\SubscriptionPolicy;
use App\Models\Campaign;
use App\Models\Certificate;
use App\Models\Donation;
use App\Models\ImpactReport;
use App\Models\Subscription;
use Illuminate\Foundation\Support\Providers\AuthServiceProvider as ServiceProvider;

class AuthServiceProvider extends ServiceProvider
{
    protected $policies = [
        Campaign::class => CampaignPolicy::class,
        Donation::class => DonationPolicy::class,
        Subscription::class => SubscriptionPolicy::class,
        Certificate::class => CertificatePolicy::class,
        ImpactReport::class => ImpactReportPolicy::class,
    ];

    public function boot(): void
    {
        $this->registerPolicies();
    }
}
