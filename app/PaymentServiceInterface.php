<?php

namespace App\Services;

interface PaymentServiceInterface
{
    public function processPayment(array $data): array;

    public function refund(string $transactionId, float $amount): array;

    public function verifyTransaction(string $transactionId): bool;

    public function createSubscription(array $data): array;

    public function cancelSubscription(string $subscriptionId): array;
}
