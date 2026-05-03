<?php

namespace App\Services;

class PayMobPaymentDriver implements PaymentServiceInterface
{
    private $apiKey;
    private $integrationId;

    public function __construct()
    {
        $this->apiKey = config('services.paymob.api_key');
        $this->integrationId = config('services.paymob.integration_id');
    }

    public function processPayment(array $data): array
    {
        try {
            $idempotencyKey = $data['idempotency_key'] ?? null;

            $transactionId = 'PAYMOB-' . date('YmdHis') . '-' . uniqid();

            return [
                'success' => true,
                'transaction_id' => $transactionId,
                'status' => 'completed',
                'amount' => $data['amount'],
                'provider' => 'paymob',
                'idempotency_key' => $idempotencyKey,
            ];
        } catch (\Exception $e) {
            return [
                'success' => false,
                'error' => $e->getMessage(),
                'provider' => 'paymob',
            ];
        }
    }

    public function refund(string $transactionId, float $amount): array
    {
        try {
            $refundId = 'REFUND-' . date('YmdHis') . '-' . uniqid();

            return [
                'success' => true,
                'refund_id' => $refundId,
                'transaction_id' => $transactionId,
                'amount' => $amount,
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
        return strpos($transactionId, 'PAYMOB-') === 0;
    }

    public function createSubscription(array $data): array
    {
        try {
            $subscriptionId = 'SUB-' . date('YmdHis') . '-' . uniqid();

            return [
                'success' => true,
                'subscription_id' => $subscriptionId,
                'status' => 'active',
                'amount' => $data['amount'],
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
}
