<?php

namespace App\Http\Controllers;

use App\Models\Subscription;
use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;

class SubscriptionController extends Controller
{
    public function store(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'campaign_id' => 'required|exists:campaigns,id',
            'amount' => 'required|numeric|min:0.01',
            'frequency' => 'required|in:weekly,monthly,yearly',
        ]);

        $subscription = Subscription::create([
            ...$validated,
            'user_id' => auth()->id(),
            'status' => 'active',
            'next_charge_at' => $this->calculateNextCharge($validated['frequency']),
        ]);

        return response()->json($subscription, 201);
    }

    public function index(): JsonResponse
    {
        return response()->json(
            auth()->user()->subscriptions()->with('campaign')->paginate(15)
        );
    }

    public function show(Subscription $subscription): JsonResponse
    {
        $this->authorize('view', $subscription);

        return response()->json($subscription->load('campaign'));
    }

    public function pause(Subscription $subscription): JsonResponse
    {
        $this->authorize('update', $subscription);

        $subscription->pause();

        return response()->json(['message' => 'Subscription paused']);
    }

    public function resume(Subscription $subscription): JsonResponse
    {
        $this->authorize('update', $subscription);

        $subscription->resume();

        return response()->json(['message' => 'Subscription resumed']);
    }

    public function cancel(Subscription $subscription): JsonResponse
    {
        $this->authorize('delete', $subscription);

        $subscription->cancel();

        return response()->json(['message' => 'Subscription cancelled']);
    }

    private function calculateNextCharge(string $frequency): \DateTime
    {
        return match ($frequency) {
            'weekly' => now()->addWeek(),
            'monthly' => now()->addMonth(),
            'yearly' => now()->addYear(),
        };
    }
}
