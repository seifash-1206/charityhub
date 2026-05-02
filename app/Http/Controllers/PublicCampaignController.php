<?php

namespace App\Http\Controllers;

use App\Models\Campaign;
use Illuminate\View\View;

class PublicCampaignController extends Controller
{
    public function index(): View
    {
        $campaigns = Campaign::where('status', 'active')
            ->orderBy('created_at', 'desc')
            ->paginate(12);

        return view('public.campaigns.index', compact('campaigns'));
    }

    public function show(string $slug): View
    {
        $campaign = Campaign::where('slug', $slug)
            ->where('status', 'active')
            ->firstOrFail();

        $donations = $campaign->donations()
            ->where('status', 'completed')
            ->with('user')
            ->latest()
            ->limit(5)
            ->get();

        $volunteers = $campaign->volunteers()
            ->with('user')
            ->latest()
            ->limit(5)
            ->get();

        $impactReports = $campaign->impactReports()
            ->where('status', 'published')
            ->latest()
            ->limit(3)
            ->get();

        return view('public.campaigns.show', compact('campaign', 'donations', 'volunteers', 'impactReports'));
    }

    public function donationForm(string $slug): View
    {
        $campaign = Campaign::where('slug', $slug)
            ->where('status', 'active')
            ->firstOrFail();

        return view('public.campaigns.donation-form', compact('campaign'));
    }
}
