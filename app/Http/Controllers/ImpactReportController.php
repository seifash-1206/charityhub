<?php

namespace App\Http\Controllers;

use App\Models\Campaign;
use App\Models\ImpactReport;
use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;

class ImpactReportController extends Controller
{
    public function store(Request $request, Campaign $campaign): JsonResponse
    {
        $this->authorize('create', ImpactReport::class);

        $validated = $request->validate([
            'title' => 'required|string|max:255',
            'content' => 'required|string',
            'metrics' => 'nullable|array',
            'image_url' => 'nullable|url',
            'status' => 'required|in:draft,published',
        ]);

        $report = ImpactReport::create([
            ...$validated,
            'campaign_id' => $campaign->id,
            'user_id' => auth()->id(),
        ]);

        return response()->json($report, 201);
    }

    public function show(ImpactReport $report): JsonResponse
    {
        $report->incrementViews();

        return response()->json($report->load('campaign', 'user'));
    }

    public function update(Request $request, ImpactReport $report): JsonResponse
    {
        $this->authorize('update', $report);

        $validated = $request->validate([
            'title' => 'string|max:255',
            'content' => 'string',
            'metrics' => 'nullable|array',
            'image_url' => 'nullable|url',
            'status' => 'in:draft,published',
        ]);

        $report->update($validated);

        return response()->json($report);
    }

    public function campaignReports(Campaign $campaign): JsonResponse
    {
        return response()->json(
            $campaign->impactReports()
                ->where('status', 'published')
                ->with('user')
                ->latest()
                ->paginate(10)
        );
    }
}
