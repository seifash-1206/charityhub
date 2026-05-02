<?php

namespace App\Jobs;

use App\Mail\DonationConfirmation;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Mail;

class SendDonationConfirmationEmail implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public function __construct(private $donation) {}

    public function handle(): void
    {
        Mail::to($this->donation->user->email)
            ->send(new DonationConfirmation($this->donation));
    }

    public function failed(\Exception $exception): void
    {
        \Illuminate\Support\Facades\Log::error('Failed to send donation email', [
            'donation_id' => $this->donation->id,
            'error' => $exception->getMessage(),
        ]);
    }
}
