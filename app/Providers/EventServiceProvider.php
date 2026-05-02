<?php

namespace App\Providers;

use App\DonationReceived;
use App\GenerateCertificatePDF;
use App\SendDonationConfirmationEmail;
use App\UpdateCampaignLedger;
use Illuminate\Foundation\Support\Providers\EventServiceProvider as ServiceProvider;

class EventServiceProvider extends ServiceProvider
{
    protected $listen = [
        DonationReceived::class => [
            GenerateCertificatePDF::class,
            SendDonationConfirmationEmail::class,
            UpdateCampaignLedger::class,
        ],
    ];

    public function boot(): void {}
}
