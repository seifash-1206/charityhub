<?php

namespace App\Http\Controllers;

use App\Models\Campaign;
use Illuminate\View\View;

class PublicImpactReportController extends Controller
{
    public function show(string $slug, int $id): View
    {
        $campaign = Campaign::where('slug', $slug)
            ->where('status', 'active')
            ->firstOrFail();

        $report = $campaign->impactReports()
            ->where('status', 'published')
            ->findOrFail($id);

        $report->incrementViews();

        $galleries = $report->galleries()
            ->orderBy('order')
            ->get();

        return view('public.impact-reports.show', compact('campaign', 'report', 'galleries'));
    }

    public function index(string $slug): View
    {
        $campaign = Campaign::where('slug', $slug)
            ->where('status', 'active')
            ->firstOrFail();

        $reports = $campaign->impactReports()
            ->where('status', 'published')
            ->latest()
            ->paginate(9);

        return view('public.impact-reports.index', compact('campaign', 'reports'));
    }
}
