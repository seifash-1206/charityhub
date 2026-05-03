<?php

namespace App\Providers;

use App\Events\DonationReceived;
use App\Listeners\GenerateCertificate;
use App\Listeners\SendDonationEmail;
use App\Listeners\UpdateLedger;
use Illuminate\Foundation\Support\Providers\EventServiceProvider as ServiceProvider;

class EventServiceProvider extends ServiceProvider
{
    protected $listen = [
        DonationReceived::class => [
            GenerateCertificate::class,
            SendDonationEmail::class,
            UpdateLedger::class,
        ],
    ];

    public function boot(): void
    {
        //
    }
}
