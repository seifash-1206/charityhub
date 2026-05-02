<?php

namespace App\Http\Controllers;

use App\Models\Campaign;
use App\Models\Volunteer;
use App\Models\VolunteerSchedule;
use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;

class VolunteerController extends Controller
{
    public function register(Request $request, Campaign $campaign): JsonResponse
    {
        $validated = $request->validate([
            'skills' => 'nullable|string',
        ]);

        $volunteer = Volunteer::firstOrCreate(
            [
                'user_id' => auth()->id(),
                'campaign_id' => $campaign->id,
            ],
            [
                'skills' => $validated['skills'] ?? null,
                'status' => 'active',
            ]
        );

        return response()->json($volunteer, 201);
    }

    public function scheduleWork(Request $request, Campaign $campaign): JsonResponse
    {
        $validated = $request->validate([
            'date' => 'required|date',
            'hours' => 'required|numeric|min:0.5|max:24',
            'description' => 'nullable|string',
        ]);

        $volunteer = Volunteer::where('user_id', auth()->id())
            ->where('campaign_id', $campaign->id)
            ->firstOrFail();

        $schedule = VolunteerSchedule::create([
            'volunteer_id' => $volunteer->id,
            'campaign_id' => $campaign->id,
            'date' => $validated['date'],
            'hours' => $validated['hours'],
            'description' => $validated['description'] ?? null,
            'status' => 'scheduled',
        ]);

        return response()->json($schedule, 201);
    }

    public function completeSchedule(VolunteerSchedule $schedule): JsonResponse
    {
        $this->authorize('update', $schedule);

        $schedule->markCompleted();

        return response()->json(['message' => 'Schedule marked as completed']);
    }

    public function userVolunteering(): JsonResponse
    {
        return response()->json(
            auth()->user()->volunteers()->with('campaign', 'schedules')->paginate(15)
        );
    }

    public function campaignVolunteers(Campaign $campaign): JsonResponse
    {
        return response()->json(
            $campaign->volunteers()->with('user', 'schedules')->paginate(15)
        );
    }
}
