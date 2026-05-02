<?php

namespace App;

use App\Models\Donation;
use Livewire\Component;

class LiveDonationFeed extends Component
{
    public $campaignId;
    public $donations = [];
    public $perPage = 10;

    public function mount($campaignId)
    {
        $this->campaignId = $campaignId;
        $this->loadDonations();
    }

    public function loadDonations()
    {
        $this->donations = Donation::where('campaign_id', $this->campaignId)
            ->where('status', 'completed')
            ->with('user', 'campaign')
            ->latest()
            ->limit($this->perPage)
            ->get()
            ->map(fn($donation) => [
                'id' => $donation->id,
                'donor_name' => $donation->user->name,
                'amount' => $donation->amount,
                'currency' => $donation->currency,
                'created_at' => $donation->created_at->toDateTimeString(),
                'time_ago' => $donation->created_at->diffForHumans(),
            ])
            ->toArray();
    }

    public function loadMore()
    {
        $this->perPage += 10;
        $this->loadDonations();
    }

    public function render()
    {
        return view('livewire.live-donation-feed');
    }
}
