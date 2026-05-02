<?php

namespace Tests\Feature;

use App\Models\Campaign;
use App\Models\Donation;
use App\Models\User;
use App\DonationService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class DonationPaymentFlowTest extends TestCase
{
    use RefreshDatabase;

    private User $donor;
    private Campaign $campaign;

    protected function setUp(): void
    {
        parent::setUp();

        $this->donor = User::factory()->create(['role' => 'donor']);
        $this->campaign = Campaign::factory()->create([
            'goal_amount' => 100000,
            'current_amount' => 0,
            'status' => 'active',
        ]);
    }

    public function test_donation_creation_with_idempotency()
    {
        $idempotencyKey = 'test-' . now()->timestamp;

        $response1 = $this->actingAs($this->donor)
            ->postJson('/api/donations', [
                'campaign_id' => $this->campaign->id,
                'amount' => 500,
                'currency' => 'USD',
                'payment_method' => 'credit_card',
                'idempotency_key' => $idempotencyKey,
            ]);

        $response1->assertStatus(201);
        $donationId1 = $response1->json('data.id');

        // Same idempotency key should return same donation
        $response2 = $this->actingAs($this->donor)
            ->postJson('/api/donations', [
                'campaign_id' => $this->campaign->id,
                'amount' => 500,
                'currency' => 'USD',
                'payment_method' => 'credit_card',
                'idempotency_key' => $idempotencyKey,
            ]);

        $response2->assertStatus(201);
        $donationId2 = $response2->json('data.id');

        $this->assertEquals($donationId1, $donationId2, 'Idempotency key should return same donation');
    }

    public function test_donation_creates_audit_log()
    {
        $this->actingAs($this->donor)
            ->postJson('/api/donations', [
                'campaign_id' => $this->campaign->id,
                'amount' => 500,
                'currency' => 'USD',
                'payment_method' => 'credit_card',
            ]);

        $this->assertDatabaseHas('audit_logs', [
            'action' => 'DONATION_INITIATED',
            'model' => 'Donation',
            'user_id' => $this->donor->id,
        ]);
    }

    public function test_refund_updates_audit_log()
    {
        $donation = Donation::factory()->create([
            'user_id' => $this->donor->id,
            'campaign_id' => $this->campaign->id,
            'amount' => 500,
            'status' => 'completed',
            'transaction_id' => 'test-txn-123',
        ]);

        $this->actingAs($this->donor)
            ->postJson("/api/donations/{$donation->id}/refund");

        $this->assertDatabaseHas('audit_logs', [
            'action' => 'DONATION_REFUNDED',
            'model_id' => $donation->id,
        ]);
    }

    public function test_donation_validation_errors()
    {
        $response = $this->actingAs($this->donor)
            ->postJson('/api/donations', [
                'campaign_id' => 9999, // Non-existent campaign
                'amount' => -100, // Negative amount
            ]);

        $response->assertStatus(422);
        $response->assertJsonValidationErrors(['campaign_id', 'amount']);
    }

    public function test_subscription_creation()
    {
        $response = $this->actingAs($this->donor)
            ->postJson('/api/subscriptions', [
                'campaign_id' => $this->campaign->id,
                'amount' => 100,
                'frequency' => 'monthly',
                'currency' => 'USD',
                'payment_method' => 'credit_card',
            ]);

        $response->assertStatus(201);
        $response->assertJsonStructure(['data' => ['id', 'subscription_id', 'amount', 'frequency']]);
    }
}
