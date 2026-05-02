<?php

namespace App;

interface PaymentServiceInterface
{
    public function processPayment(array $data): array;

    public function refund(string $transactionId, float $amount): array;

    public function verifyTransaction(string $transactionId): bool;
}
