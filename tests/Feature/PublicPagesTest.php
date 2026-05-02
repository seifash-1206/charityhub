<?php

namespace Tests\Feature;

use App\Models\Campaign;
use App\Models\ImpactReport;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PublicPagesTest extends TestCase
{
    use RefreshDatabase;

    private Campaign $campaign;
    private User $user;

    protected function setUp(): void
    {
        parent::setUp();
        $this->user = User::factory()->create();
        $this->campaign = Campaign::factory()->create([
            'slug' => 'clean-water-initiative',
            'status' => 'active',
            'latitude' => 40.7128,
            'longitude' => -74.0060,
            'location_name' => 'New York, NY',
        ]);
    }

    public function test_home_page_loads()
    {
        $response = $this->get('/');
        $response->assertStatus(200);
        $response->assertSee('Make a Real Impact');
    }

    public function test_campaigns_listing_page()
    {
        $response = $this->get('/campaigns');
        $response->assertStatus(200);
        $response->assertSee($this->campaign->title);
    }

    public function test_campaign_detail_page_shows_correct_info()
    {
        $response = $this->get("/campaigns/{$this->campaign->slug}");
        $response->assertStatus(200);
        $response->assertSee($this->campaign->title);
        $response->assertSee($this->campaign->description);
    }

    public function test_campaign_detail_shows_map()
    {
        $response = $this->get("/campaigns/{$this->campaign->slug}");
        $response->assertStatus(200);
        // Check that latitude/longitude is in response (used by JavaScript)
        $response->assertSee((string)$this->campaign->latitude);
    }

    public function test_campaign_detail_shows_progress()
    {
        $this->campaign->update(['current_amount' => 5000, 'goal_amount' => 10000]);

        $response = $this->get("/campaigns/{$this->campaign->slug}");
        $response->assertStatus(200);
        $response->assertSee('$5,000');
        $response->assertSee('$10,000');
    }

    public function test_donation_form_page_loads()
    {
        $response = $this->get("/campaigns/{$this->campaign->slug}/donate");
        $response->assertStatus(200);
        $response->assertSee('Donation Amount');
    }

    public function test_volunteer_registration_page()
    {
        $response = $this->get("/campaigns/{$this->campaign->slug}/volunteer");
        $response->assertStatus(200);
        $response->assertSee('Volunteer for');
    }

    public function test_volunteer_schedule_page()
    {
        $response = $this->actingAs($this->user)
            ->get("/campaigns/{$this->campaign->slug}/volunteer/schedule");
        $response->assertStatus(200);
    }

    public function test_impact_report_page()
    {
        $report = ImpactReport::factory()->create([
            'campaign_id' => $this->campaign->id,
            'status' => 'published',
        ]);

        $response = $this->get("/campaigns/{$this->campaign->slug}/impact-reports/{$report->id}");
        $response->assertStatus(200);
        $response->assertSee($report->title);
    }

    public function test_impact_reports_listing()
    {
        ImpactReport::factory()->count(3)->create([
            'campaign_id' => $this->campaign->id,
            'status' => 'published',
        ]);

        $response = $this->get("/campaigns/{$this->campaign->slug}/impact-reports");
        $response->assertStatus(200);
    }

    public function test_campaign_slug_seo_friendly()
    {
        $campaign = Campaign::factory()->create([
            'title' => 'Build Clean Water Wells',
            'status' => 'active',
        ]);

        $response = $this->get("/campaigns/{$campaign->slug}");
        $response->assertStatus(200);
    }

    public function test_social_sharing_buttons_visible()
    {
        $response = $this->get("/campaigns/{$this->campaign->slug}");
        $response->assertStatus(200);
        $response->assertSee('fa-facebook');
        $response->assertSee('fa-twitter');
    }

    public function test_campaign_sorting_by_progress()
    {
        Campaign::factory()->count(3)->create(['status' => 'active']);

        $response = $this->get('/campaigns?sort=progress');
        $response->assertStatus(200);
    }

    public function test_campaign_filtering_by_category()
    {
        $this->campaign->update(['category' => 'education']);

        $response = $this->get('/campaigns?category=education');
        $response->assertStatus(200);
        $response->assertSee($this->campaign->title);
    }

    public function test_inactive_campaign_not_visible()
    {
        $inactive = Campaign::factory()->create(['status' => 'inactive']);

        $response = $this->get('/campaigns');
        $response->assertDontSee($inactive->title);
    }

    public function test_campaign_completion_message()
    {
        $completed = Campaign::factory()->create([
            'status' => 'active',
            'goal_amount' => 10000,
            'current_amount' => 10000,
        ]);

        $response = $this->get("/campaigns/{$completed->slug}");
        $response->assertStatus(200);
    }

    public function test_donation_goal_metadata()
    {
        $response = $this->get("/campaigns/{$this->campaign->slug}");
        $response->assertStatus(200);
        // Check that goal amount is displayed
        $response->assertSee('of $');
    }
}
