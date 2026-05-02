<?php

namespace App\Mail;

use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

class DonationConfirmation extends Mailable
{
    use Queueable, SerializesModels;

    public function __construct(private $donation) {}

    public function envelope(): Envelope
    {
        return new Envelope(
            subject: "Donation Confirmation - {$this->donation->campaign->title}"
        );
    }

    public function content(): Content
    {
        return new Content(
            view: 'emails.donation-confirmation',
            with: [
                'donation' => $this->donation,
                'campaign' => $this->donation->campaign,
                'user' => $this->donation->user,
            ],
        );
    }

    public function attachments(): array
    {
        return [];
    }
}
