<?php

namespace App\Services;

use Illuminate\Support\Str;

class PaymentService implements PaymentServiceInterface
{
    public function processPayment(array $data): array
    {
        $transactionId = 'TXN-' . Str::uuid();

        return [
            'success' => true,
            'transaction_id' => $transactionId,
            'amount' => $data['amount'],
            'timestamp' => now()->toIso8601String(),
        ];
    }

    public function refund(string $transactionId, float $amount): array
    {
        return [
            'success' => true,
            'transaction_id' => $transactionId,
            'refund_id' => 'REF-' . Str::uuid(),
            'amount' => $amount,
            'timestamp' => now()->toIso8601String(),
        ];
    }

    public function verifyTransaction(string $transactionId): bool
    {
        return ! empty($transactionId);
    }

    public function createSubscription(array $data): array
    {
        return [
            'success' => true,
            'subscription_id' => 'SUB-' . Str::uuid(),
            'customer_id' => $data['customer_id'] ?? 'CUST-' . Str::uuid(),
        ];
    }

    public function cancelSubscription(string $subscriptionId): array
    {
        return [
            'success' => true,
            'subscription_id' => $subscriptionId,
        ];
    }
}
