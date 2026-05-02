<?php

namespace App\Http\Controllers;

use App\Models\Donation;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;

class StripeWebhookController extends Controller
{
    public function handleWebhook(Request $request): JsonResponse
    {
        $payload = $request->getContent();
        $signature = $request->header('Stripe-Signature');
        $secret = config('services.stripe.webhook_secret');

        try {
            $event = \Stripe\Webhook::constructEvent($payload, $signature, $secret);
        } catch (\UnexpectedValueException $e) {
            return response()->json(['error' => 'Invalid payload'], 400);
        } catch (\Stripe\Exception\SignatureVerificationException $e) {
            return response()->json(['error' => 'Invalid signature'], 400);
        }

        match ($event->type) {
            'payment_intent.succeeded' => $this->handlePaymentSucceeded($event->data->object),
            'payment_intent.payment_failed' => $this->handlePaymentFailed($event->data->object),
            'customer.subscription.updated' => $this->handleSubscriptionUpdated($event->data->object),
            'customer.subscription.deleted' => $this->handleSubscriptionCancelled($event->data->object),
            'charge.refunded' => $this->handleChargeRefunded($event->data->object),
            default => null,
        };

        return response()->json(['success' => true]);
    }

    private function handlePaymentSucceeded($paymentIntent): void
    {
        $metadata = $paymentIntent->metadata;
        $idempotencyKey = $metadata->idempotency_key ?? null;

        $donation = Donation::where('transaction_id', $paymentIntent->id)->first();

        if ($donation || !$idempotencyKey) {
            return;
        }

        $donation = Donation::create([
            'user_id' => $metadata->user_id,
            'campaign_id' => $metadata->campaign_id,
            'amount' => $paymentIntent->amount / 100,
            'payment_method' => 'stripe',
            'status' => 'completed',
            'transaction_id' => $paymentIntent->id,
            'idempotency_key' => $idempotencyKey,
            'currency' => strtoupper($paymentIntent->currency),
            'metadata' => ['stripe_payment_intent' => $paymentIntent->id],
        ]);

        \App\DonationReceived::dispatch($donation);

        Log::info('Stripe payment succeeded', [
            'transaction_id' => $paymentIntent->id,
            'amount' => $paymentIntent->amount / 100,
        ]);
    }

    private function handlePaymentFailed($paymentIntent): void
    {
        $metadata = $paymentIntent->metadata;

        $donation = Donation::where('transaction_id', $paymentIntent->id)->first();

        if ($donation) {
            $donation->update(['status' => 'failed']);
        }

        Log::error('Stripe payment failed', [
            'transaction_id' => $paymentIntent->id,
            'error' => $paymentIntent->last_payment_error?->message,
        ]);
    }

    private function handleSubscriptionUpdated($subscription): void
    {
        $metadata = $subscription->metadata;

        $userSubscription = \App\Models\Subscription::where('campaign_id', $metadata->campaign_id)
            ->where('user_id', $metadata->user_id)
            ->first();

        if ($userSubscription) {
            $userSubscription->update(['status' => 'active']);
        }

        Log::info('Stripe subscription updated', [
            'subscription_id' => $subscription->id,
        ]);
    }

    private function handleSubscriptionCancelled($subscription): void
    {
        $metadata = $subscription->metadata;

        $userSubscription = \App\Models\Subscription::where('campaign_id', $metadata->campaign_id)
            ->where('user_id', $metadata->user_id)
            ->first();

        if ($userSubscription) {
            $userSubscription->update([
                'status' => 'cancelled',
                'cancelled_at' => now(),
            ]);
        }

        Log::info('Stripe subscription cancelled', [
            'subscription_id' => $subscription->id,
        ]);
    }

    private function handleChargeRefunded($charge): void
    {
        $donation = Donation::where('transaction_id', $charge->payment_intent)->first();

        if ($donation) {
            $donation->update(['status' => 'refunded']);
        }

        Log::info('Stripe charge refunded', [
            'transaction_id' => $charge->payment_intent,
            'refund_id' => $charge->refunds->data[0]->id ?? null,
        ]);
    }
}
