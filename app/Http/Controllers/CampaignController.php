<?php

namespace App\Http\Controllers;

use App\Models\Campaign;
use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;

class CampaignController extends Controller
{
    public function index(): JsonResponse
    {
        return response()->json(Campaign::with('user')->paginate(15));
    }

    public function show(Campaign $campaign): JsonResponse
    {
        return response()->json($campaign->load('user', 'donations', 'volunteers'));
    }

    public function store(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'title' => 'required|string|max:255',
            'description' => 'required|string',
            'detailed_content' => 'nullable|string',
            'goal_amount' => 'required|numeric|min:0.01',
            'deadline' => 'required|date|after:now',
            'category' => 'nullable|string|max:100',
            'image_url' => 'nullable|url',
            'beneficiary_count' => 'nullable|integer|min:0',
        ]);

        $campaign = Campaign::create([
            ...$validated,
            'user_id' => auth()->id(),
            'status' => 'draft',
        ]);

        return response()->json($campaign, 201);
    }

    public function update(Request $request, Campaign $campaign): JsonResponse
    {
        $this->authorize('update', $campaign);

        $validated = $request->validate([
            'title' => 'string|max:255',
            'description' => 'string',
            'detailed_content' => 'nullable|string',
            'goal_amount' => 'numeric|min:0.01',
            'deadline' => 'date|after:now',
            'status' => 'in:draft,active,completed,cancelled',
            'category' => 'nullable|string|max:100',
            'image_url' => 'nullable|url',
            'beneficiary_count' => 'nullable|integer|min:0',
        ]);

        $campaign->update($validated);

        return response()->json($campaign);
    }

    public function destroy(Campaign $campaign): JsonResponse
    {
        $this->authorize('delete', $campaign);

        $campaign->delete();

        return response()->json(['message' => 'Campaign deleted']);
    }
}
