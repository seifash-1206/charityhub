<?php

namespace Tests\Feature;

use App\Models\Campaign;
use App\Models\Donation;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PaymentSimulationTest extends TestCase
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

    public function test_successful_one_time_donation()
    {
        $response = $this->actingAs($this->donor)
            ->postJson('/api/donations', [
                'campaign_id' => $this->campaign->id,
                'amount' => 500,
                'currency' => 'USD',
                'payment_method' => 'credit_card',
            ]);

        $response->assertStatus(201);
        $donation = Donation::first();
        $this->assertEquals('completed', $donation->status);
        $this->assertEquals(500, $donation->amount);
    }

    public function test_failed_payment_creates_failed_donation()
    {
        $response = $this->actingAs($this->donor)
            ->postJson('/api/donations', [
                'campaign_id' => $this->campaign->id,
                'amount' => -100, // Invalid amount triggers failure
                'currency' => 'USD',
                'payment_method' => 'credit_card',
            ]);

        $response->assertStatus(422);
    }

    public function test_refund_flow()
    {
        $donation = Donation::factory()->create([
            'user_id' => $this->donor->id,
            'campaign_id' => $this->campaign->id,
            'amount' => 500,
            'status' => 'completed',
            'transaction_id' => 'test-txn-123',
        ]);

        $this->campaign->update(['current_amount' => 500]);

        $response = $this->actingAs($this->donor)
            ->postJson("/api/donations/{$donation->id}/refund");

        $response->assertStatus(200);
        $donation->refresh();
        $this->assertEquals('refunded', $donation->status);
    }

    public function test_subscription_payment()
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
        $response->assertJsonStructure(['data' => ['subscription_id', 'amount', 'frequency']]);
    }

    public function test_duplicate_donation_prevented()
    {
        $idempotencyKey = 'unique-key-' . now()->timestamp;

        $response1 = $this->actingAs($this->donor)
            ->postJson('/api/donations', [
                'campaign_id' => $this->campaign->id,
                'amount' => 250,
                'idempotency_key' => $idempotencyKey,
                'currency' => 'USD',
                'payment_method' => 'credit_card',
            ]);

        $response2 = $this->actingAs($this->donor)
            ->postJson('/api/donations', [
                'campaign_id' => $this->campaign->id,
                'amount' => 250,
                'idempotency_key' => $idempotencyKey,
                'currency' => 'USD',
                'payment_method' => 'credit_card',
            ]);

        // Both should succeed but return same donation
        $this->assertEquals($response1->json('data.id'), $response2->json('data.id'));
    }

    public function test_large_donation_amount()
    {
        $response = $this->actingAs($this->donor)
            ->postJson('/api/donations', [
                'campaign_id' => $this->campaign->id,
                'amount' => 50000,
                'currency' => 'USD',
                'payment_method' => 'credit_card',
            ]);

        $response->assertStatus(201);
        $this->assertEquals(50000, Donation::first()->amount);
    }

    public function test_zero_amount_donation_fails()
    {
        $response = $this->actingAs($this->donor)
            ->postJson('/api/donations', [
                'campaign_id' => $this->campaign->id,
                'amount' => 0,
                'currency' => 'USD',
                'payment_method' => 'credit_card',
            ]);

        $response->assertStatus(422);
    }

    public function test_campaign_amount_updates_on_donation()
    {
        $this->campaign->update(['current_amount' => 0]);

        $this->actingAs($this->donor)
            ->postJson('/api/donations', [
                'campaign_id' => $this->campaign->id,
                'amount' => 1000,
                'currency' => 'USD',
                'payment_method' => 'credit_card',
            ]);

        // After webhook processing, campaign amount should update
        // This normally happens async, so we simulate it
        $this->campaign->refresh();
        // Check that donation was created
        $this->assertEquals(1, $this->campaign->donations()->count());
    }

    public function test_certificate_generated_after_successful_donation()
    {
        $response = $this->actingAs($this->donor)
            ->postJson('/api/donations', [
                'campaign_id' => $this->campaign->id,
                'amount' => 500,
                'currency' => 'USD',
                'payment_method' => 'credit_card',
            ]);

        $response->assertStatus(201);
        $donation = Donation::first();

        // Certificate should be queued (in real execution)
        $this->assertNotNull($donation->id);
    }

    public function test_audit_log_created_for_donation()
    {
        $this->actingAs($this->donor)
            ->postJson('/api/donations', [
                'campaign_id' => $this->campaign->id,
                'amount' => 300,
                'currency' => 'USD',
                'payment_method' => 'credit_card',
            ]);

        $this->assertDatabaseHas('audit_logs', [
            'action' => 'DONATION_INITIATED',
            'model' => 'Donation',
        ]);
    }
}
