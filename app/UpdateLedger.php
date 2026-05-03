<?php

namespace App\Listeners;

use App\Events\DonationReceived;
use Illuminate\Contracts\Queue\ShouldQueue;

class UpdateLedger implements ShouldQueue
{
    public function handle(DonationReceived $event): void
    {
        if (! $event->donation->isCompleted()) {
            return;
        }

        $event->donation->campaign->increment('current_amount', $event->donation->amount);
    }
}
