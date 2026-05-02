<?php

namespace App;

use App\Models\Campaign;
use App\Models\Donation;
use Livewire\Component;

class LiveCampaignProgress extends Component
{
    public Campaign $campaign;
    public $progressPercentage = 0;
    public $recentDonations = [];
    public $totalDonors = 0;

    public function mount(Campaign $campaign)
    {
        $this->campaign = $campaign;
        $this->updateStats();
    }

    public function updateStats()
    {
        $this->campaign->refresh();
        $this->progressPercentage = $this->campaign->getProgressPercentage();

        $this->recentDonations = Donation::where('campaign_id', $this->campaign->id)
            ->where('status', 'completed')
            ->with('user')
            ->latest()
            ->limit(5)
            ->get()
            ->map(fn($donation) => [
                'donor' => $donation->user->name,
                'amount' => $donation->amount,
                'currency' => $donation->currency,
                'time' => $donation->created_at->diffForHumans(),
            ])
            ->toArray();

        $this->totalDonors = Donation::where('campaign_id', $this->campaign->id)
            ->where('status', 'completed')
            ->distinct('user_id')
            ->count('user_id');
    }

    public function render()
    {
        return view('livewire.live-campaign-progress');
    }
}
