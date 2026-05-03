<?php

namespace App\Services;

use App\Events\DonationReceived;
use App\Models\AuditLog;
use App\Models\Donation;
use Illuminate\Support\Str;

class DonationService
{
    private PaymentServiceInterface $paymentService;

    public function __construct()
    {
        $driver = config('services.payment_driver', 'paymob');

        $this->paymentService = match ($driver) {
            'stripe' => app(StripePaymentDriver::class),
            'paymob' => app(PayMobPaymentDriver::class),
            default => app(PaymentService::class),
        };
    }

    public function processDonation(array $data): Donation
    {
        $idempotencyKey = $data['idempotency_key'] ?? Str::uuid();

        $existing = Donation::where('idempotency_key', $idempotencyKey)->first();
        if ($existing) {
            return $existing;
        }

        $paymentResult = $this->paymentService->processPayment([
            'amount' => $data['amount'],
            'currency' => $data['currency'] ?? 'USD',
            'payment_method' => $data['payment_method'] ?? 'credit_card',
            'user_id' => $data['user_id'],
            'campaign_id' => $data['campaign_id'],
            'description' => $data['description'] ?? 'Donation',
            'idempotency_key' => $idempotencyKey,
        ]);

        $donation = Donation::create([
            'user_id' => $data['user_id'],
            'campaign_id' => $data['campaign_id'],
            'amount' => $data['amount'],
            'payment_method' => $data['payment_method'] ?? 'credit_card',
            'status' => $paymentResult['success'] ? 'completed' : 'failed',
            'transaction_id' => $paymentResult['transaction_id'] ?? null,
            'idempotency_key' => $idempotencyKey,
            'notes' => $data['notes'] ?? null,
            'currency' => $data['currency'] ?? 'USD',
            'metadata' => array_merge(
                $data['metadata'] ?? [],
                ['provider' => $paymentResult['provider'] ?? 'unknown']
            ),
        ]);

        if ($donation->isCompleted()) {
            DonationReceived::dispatch($donation);
        }

        AuditLog::log(
            action: 'DONATION_INITIATED',
            model: 'Donation',
            modelId: $donation->id,
            changes: ['status' => $donation->status],
            description: "Donation of {$donation->amount} {$donation->currency} initiated"
        );

        return $donation;
    }

    public function refundDonation(Donation $donation): bool
    {
        if ($donation->status !== 'completed') {
            return false;
        }

        $result = $this->paymentService->refund(
            $donation->transaction_id,
            $donation->amount->toFloat()
        );

        if ($result['success']) {
            $donation->markRefunded();

            AuditLog::log(
                action: 'DONATION_REFUNDED',
                model: 'Donation',
                modelId: $donation->id,
                changes: ['refund_id' => $result['refund_id'] ?? null],
                description: "Donation refunded: {$result['refund_id']}"
            );

            return true;
        }

        return false;
    }

    public function createSubscription(array $data): array
    {
        return $this->paymentService->createSubscription([
            'customer_id' => $data['customer_id'] ?? null,
            'user_id' => $data['user_id'],
            'campaign_id' => $data['campaign_id'],
            'amount' => $data['amount'],
            'frequency' => $data['frequency'] ?? 'monthly',
            'currency' => $data['currency'] ?? 'USD',
            'name' => $data['campaign_name'] ?? 'Recurring Donation',
        ]);
    }

    public function cancelSubscription(string $subscriptionId): array
    {
        return $this->paymentService->cancelSubscription($subscriptionId);
    }
}
