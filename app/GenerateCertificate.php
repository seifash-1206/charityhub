<?php

namespace App\Listeners;

use App\Events\DonationReceived;
use App\Models\Certificate;
use Illuminate\Contracts\Queue\ShouldQueue;

class GenerateCertificate implements ShouldQueue
{
    public function handle(DonationReceived $event): void
    {
        if (! $event->donation->isCompleted()) {
            return;
        }

        Certificate::create([
            'user_id' => $event->donation->user_id,
            'campaign_id' => $event->donation->campaign_id,
            'certificate_number' => Certificate::generateNumber(),
            'type' => 'donation',
            'amount_or_hours' => $event->donation->amount,
        ]);
    }
}
