<?php

namespace App\Jobs;

use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;

class ExportCampaignReport implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public $timeout = 300;

    public function __construct(private $campaignId, private $userId) {}

    public function handle(): void
    {
        $campaign = \App\Models\Campaign::findOrFail($this->campaignId);
        $user = \App\Models\User::findOrFail($this->userId);

        $donations = $campaign->donations()
            ->where('status', 'completed')
            ->get();

        $fileName = "campaign_report_{$campaign->id}_" . date('YmdHis') . ".csv";
        $filePath = storage_path("app/reports/{$fileName}");

        if (!file_exists(storage_path('app/reports'))) {
            mkdir(storage_path('app/reports'), 0755, true);
        }

        $file = fopen($filePath, 'w');

        fputcsv($file, [
            'Campaign ID',
            'Campaign Title',
            'Total Donations',
            'Total Amount',
            'Goal Amount',
            'Progress %',
            'Donor Count',
            'Report Generated',
        ]);

        fputcsv($file, [
            $campaign->id,
            $campaign->title,
            $donations->count(),
            $donations->sum('amount'),
            $campaign->goal_amount,
            $campaign->getProgressPercentage(),
            $donations->pluck('user_id')->unique()->count(),
            now()->toDateTimeString(),
        ]);

        fclose($file);

        \App\Models\AuditLog::log(
            action: 'REPORT_EXPORTED',
            model: 'Campaign',
            modelId: $campaign->id,
            description: "Campaign report exported to {$filePath}"
        );
    }
}
