<?php

namespace App\Http\Controllers;

use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;

class PayMobWebhookController extends Controller
{
    public function handleWebhook(Request $request): JsonResponse
    {
        $data = $request->all();

        $signature = $request->header('X-Paymob-Signature');
        $expectedSignature = hash_hmac('sha256', json_encode($data), config('services.paymob.hmac_secret'));

        if (!hash_equals($signature ?? '', $expectedSignature)) {
            return response()->json(['error' => 'Invalid signature'], 400);
        }

        match ($data['type'] ?? null) {
            'transaction_success' => $this->handleTransactionSuccess($data),
            'transaction_failed' => $this->handleTransactionFailed($data),
            'subscription_payment' => $this->handleSubscriptionPayment($data),
            'subscription_cancelled' => $this->handleSubscriptionCancelled($data),
            'refund_processed' => $this->handleRefundProcessed($data),
            default => null,
        };

        return response()->json(['success' => true]);
    }

    private function handleTransactionSuccess(array $data): void
    {
        $transactionId = $data['transaction_id'] ?? null;
        $idempotencyKey = $data['idempotency_key'] ?? null;

        $donation = \App\Models\Donation::where('transaction_id', $transactionId)->first();

        if ($donation || !$idempotencyKey) {
            return;
        }

        $donation = \App\Models\Donation::create([
            'user_id' => $data['user_id'],
            'campaign_id' => $data['campaign_id'],
            'amount' => $data['amount'],
            'payment_method' => 'paymob',
            'status' => 'completed',
            'transaction_id' => $transactionId,
            'idempotency_key' => $idempotencyKey,
            'currency' => $data['currency'] ?? 'EGP',
            'metadata' => ['paymob_reference' => $data['reference'] ?? null],
        ]);

        \App\DonationReceived::dispatch($donation);

        Log::info('PayMob payment succeeded', [
            'transaction_id' => $transactionId,
            'amount' => $data['amount'],
        ]);
    }

    private function handleTransactionFailed(array $data): void
    {
        $transactionId = $data['transaction_id'] ?? null;

        $donation = \App\Models\Donation::where('transaction_id', $transactionId)->first();

        if ($donation) {
            $donation->update(['status' => 'failed']);
        }

        Log::error('PayMob payment failed', [
            'transaction_id' => $transactionId,
            'reason' => $data['failure_reason'] ?? null,
        ]);
    }

    private function handleSubscriptionPayment(array $data): void
    {
        $subscription = \App\Models\Subscription::where('campaign_id', $data['campaign_id'])
            ->where('user_id', $data['user_id'])
            ->first();

        if ($subscription) {
            $subscription->update(['next_charge_at' => now()->addMonth()]);
        }

        Log::info('PayMob subscription payment processed', [
            'amount' => $data['amount'],
        ]);
    }

    private function handleSubscriptionCancelled(array $data): void
    {
        $subscription = \App\Models\Subscription::where('campaign_id', $data['campaign_id'])
            ->where('user_id', $data['user_id'])
            ->first();

        if ($subscription) {
            $subscription->update([
                'status' => 'cancelled',
                'cancelled_at' => now(),
            ]);
        }

        Log::info('PayMob subscription cancelled');
    }

    private function handleRefundProcessed(array $data): void
    {
        $donation = \App\Models\Donation::where('transaction_id', $data['original_transaction_id'])->first();

        if ($donation) {
            $donation->update(['status' => 'refunded']);
        }

        Log::info('PayMob refund processed', [
            'refund_id' => $data['refund_id'],
        ]);
    }
}
