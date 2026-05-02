<?php

namespace Tests\Feature;

use App\Models\Campaign;
use App\Models\Donation;
use App\Models\User;
use App\StripePaymentDriver;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class StripeWebhookTest extends TestCase
{
    use RefreshDatabase;

    public function test_stripe_payment_success_webhook()
    {
        $user = User::factory()->create();
        $campaign = Campaign::factory()->create();
        $donation = Donation::factory()->create([
            'user_id' => $user->id,
            'campaign_id' => $campaign->id,
            'status' => 'pending',
            'transaction_id' => 'pi_test123',
        ]);

        $payload = [
            'type' => 'payment_intent.succeeded',
            'data' => [
                'object' => [
                    'id' => 'pi_test123',
                    'metadata' => [
                        'donation_id' => $donation->id,
                    ],
                ],
            ],
        ];

        $signature = $this->generateStripeSignature(json_encode($payload));

        $response = $this->postJson('/api/webhooks/stripe', $payload, [
            'Stripe-Signature' => $signature,
        ]);

        $response->assertStatus(200);
        $donation->refresh();
        $this->assertEquals('completed', $donation->status);
    }

    public function test_stripe_payment_failed_webhook()
    {
        $user = User::factory()->create();
        $campaign = Campaign::factory()->create();
        $donation = Donation::factory()->create([
            'user_id' => $user->id,
            'campaign_id' => $campaign->id,
            'status' => 'pending',
            'transaction_id' => 'pi_fail123',
        ]);

        $payload = [
            'type' => 'payment_intent.payment_failed',
            'data' => [
                'object' => [
                    'id' => 'pi_fail123',
                    'metadata' => [
                        'donation_id' => $donation->id,
                    ],
                ],
            ],
        ];

        $signature = $this->generateStripeSignature(json_encode($payload));

        $response = $this->postJson('/api/webhooks/stripe', $payload, [
            'Stripe-Signature' => $signature,
        ]);

        $response->assertStatus(200);
        $donation->refresh();
        $this->assertEquals('failed', $donation->status);
    }

    public function test_stripe_subscription_webhook()
    {
        $payload = [
            'type' => 'customer.subscription.created',
            'data' => [
                'object' => [
                    'id' => 'sub_test123',
                    'customer' => 'cus_123',
                    'metadata' => [
                        'user_id' => 1,
                        'campaign_id' => 1,
                    ],
                ],
            ],
        ];

        $signature = $this->generateStripeSignature(json_encode($payload));

        $response = $this->postJson('/api/webhooks/stripe', $payload, [
            'Stripe-Signature' => $signature,
        ]);

        $response->assertStatus(200);
    }

    public function test_invalid_webhook_signature()
    {
        $payload = ['type' => 'payment_intent.succeeded'];

        $response = $this->postJson('/api/webhooks/stripe', $payload, [
            'Stripe-Signature' => 'invalid_signature',
        ]);

        $response->assertStatus(403);
    }

    private function generateStripeSignature(string $payload): string
    {
        $secret = config('services.stripe.webhook_secret', 'test_secret');
        $timestamp = time();
        $signedContent = "$timestamp.$payload";
        $signature = hash_hmac('sha256', $signedContent, $secret);
        return "t=$timestamp,v1=$signature";
    }
}
