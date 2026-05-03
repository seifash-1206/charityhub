<?php

namespace App\Services;

use Stripe\PaymentIntent;
use Stripe\Subscription as StripeSubscription;
use Stripe\Refund;

class StripePaymentDriver implements PaymentServiceInterface
{
    public function __construct()
    {
        \Stripe\Stripe::setApiKey(config('services.stripe.secret'));
    }

    public function processPayment(array $data): array
    {
        try {
            $idempotencyKey = $data['idempotency_key'] ?? null;

            $paymentIntent = PaymentIntent::create([
                'amount' => (int)($data['amount'] * 100),
                'currency' => strtolower($data['currency'] ?? 'usd'),
                'description' => $data['description'] ?? 'Donation',
                'payment_method' => $data['payment_method_id'] ?? null,
                'confirm' => true,
                'metadata' => [
                    'user_id' => $data['user_id'] ?? null,
                    'campaign_id' => $data['campaign_id'] ?? null,
                ],
            ], [
                'idempotency_key' => $idempotencyKey,
            ]);

            return [
                'success' => $paymentIntent->status === 'succeeded',
                'transaction_id' => $paymentIntent->id,
                'status' => $paymentIntent->status,
                'amount' => $paymentIntent->amount / 100,
                'provider' => 'stripe',
            ];
        } catch (\Exception $e) {
            return [
                'success' => false,
                'error' => $e->getMessage(),
                'provider' => 'stripe',
            ];
        }
    }

    public function refund(string $transactionId, float $amount): array
    {
        try {
            $refund = Refund::create([
                'payment_intent' => $transactionId,
                'amount' => (int)($amount * 100),
            ]);

            return [
                'success' => true,
                'refund_id' => $refund->id,
                'amount' => $refund->amount / 100,
            ];
        } catch (\Exception $e) {
            return [
                'success' => false,
                'error' => $e->getMessage(),
            ];
        }
    }

    public function verifyTransaction(string $transactionId): bool
    {
        try {
            $intent = PaymentIntent::retrieve($transactionId);
            return $intent->status === 'succeeded';
        } catch (\Exception $e) {
            return false;
        }
    }

    public function createSubscription(array $data): array
    {
        try {
            $subscription = StripeSubscription::create([
                'customer' => $data['customer_id'],
                'items' => [
                    [
                        'price_data' => [
                            'currency' => strtolower($data['currency'] ?? 'usd'),
                            'product_data' => [
                                'name' => $data['name'] ?? 'Recurring Donation',
                            ],
                            'unit_amount' => (int)($data['amount'] * 100),
                            'recurring' => [
                                'interval' => $this->mapFrequency($data['frequency'] ?? 'monthly'),
                                'interval_count' => 1,
                            ],
                        ],
                    ],
                ],
                'metadata' => [
                    'user_id' => $data['user_id'],
                    'campaign_id' => $data['campaign_id'],
                ],
            ]);

            return [
                'success' => true,
                'subscription_id' => $subscription->id,
                'status' => $subscription->status,
            ];
        } catch (\Exception $e) {
            return [
                'success' => false,
                'error' => $e->getMessage(),
            ];
        }
    }

    public function cancelSubscription(string $subscriptionId): array
    {
        try {
            $subscription = StripeSubscription::retrieve($subscriptionId);
            $subscription->cancel();

            return [
                'success' => true,
                'subscription_id' => $subscriptionId,
            ];
        } catch (\Exception $e) {
            return [
                'success' => false,
                'error' => $e->getMessage(),
            ];
        }
    }

    private function mapFrequency(string $frequency): string
    {
        return match ($frequency) {
            'weekly' => 'week',
            'yearly' => 'year',
            default => 'month',
        };
    }
}
