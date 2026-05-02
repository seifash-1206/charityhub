<?php

namespace App\Jobs;

use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;

class UpdateCampaignLedger implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public function __construct(private $donation) {}

    public function handle(): void
    {
        if (!$this->donation->isCompleted()) {
            return;
        }

        $campaign = $this->donation->campaign;
        $campaign->increment('current_amount', $this->donation->amount);

        \App\Models\AuditLog::log(
            action: 'DONATION_COMPLETED',
            model: 'Campaign',
            modelId: $campaign->id,
            changes: ['amount_increased' => $this->donation->amount],
            description: "Donation of {$this->donation->amount} added to ledger"
        );
    }
}
