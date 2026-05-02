<?php

namespace App;

use App\Models\Donation;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Support\Facades\Mail;

class SendDonationEmail implements ShouldQueue
{
    public function handle(DonationReceived $event): void
    {
        if (! $event->donation->isCompleted()) {
            return;
        }

        Mail::raw(
            "Thank you for your donation of {$event->donation->amount} {$event->donation->currency} to {$event->donation->campaign->title}",
            function ($message) use ($event) {
                $message->to($event->donation->user->email)
                    ->subject('Donation Confirmation - CharityHub');
            }
        );
    }
}
