<?php

namespace App\Http\Controllers;

use App\Services\DonationService;
use App\Models\Donation;
use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;

class DonationController extends Controller
{
    public function __construct(private DonationService $donationService) {}

    public function index(): JsonResponse
    {
        return response()->json(Donation::with('user', 'campaign')->paginate(15));
    }

    public function show(Donation $donation): JsonResponse
    {
        return response()->json($donation->load('user', 'campaign'));
    }

    public function store(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'campaign_id' => 'required|exists:campaigns,id',
            'amount' => 'required|numeric|min:0.01',
            'payment_method' => 'required|in:credit_card,debit_card,paypal,bank_transfer',
            'idempotency_key' => 'nullable|string|unique:donations,idempotency_key',
            'notes' => 'nullable|string',
            'currency' => 'nullable|string|size:3',
            'metadata' => 'nullable|array',
        ]);

        $donation = $this->donationService->processDonation([
            ...$validated,
            'user_id' => auth()->id(),
        ]);

        return response()->json($donation, 201);
    }

    public function refund(Donation $donation): JsonResponse
    {
        $this->authorize('refund', $donation);

        $success = $this->donationService->refundDonation($donation);

        if (! $success) {
            return response()->json(['error' => 'Cannot refund this donation'], 422);
        }

        return response()->json(['message' => 'Donation refunded successfully']);
    }

    public function userDonations(): JsonResponse
    {
        return response()->json(
            auth()->user()->donations()->with('campaign')->paginate(15)
        );
    }
}
