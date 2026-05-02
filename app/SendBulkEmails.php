<?php

namespace App\Jobs;

use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Mail;

class SendBulkEmails implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public function __construct(private $emails, private $mailClass, private $data = []) {}

    public function handle(): void
    {
        foreach ($this->emails as $email) {
            try {
                Mail::to($email)->send(new $this->mailClass($this->data));
            } catch (\Exception $e) {
                \Illuminate\Support\Facades\Log::error("Failed to send email to {$email}", [
                    'error' => $e->getMessage(),
                ]);
            }
        }
    }

    public function failed(\Exception $exception): void
    {
        \Illuminate\Support\Facades\Log::error('Bulk email job failed', [
            'error' => $exception->getMessage(),
        ]);
    }
}
