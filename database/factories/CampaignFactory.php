<?php

namespace Database\Factories;

use App\Models\Campaign;
use Illuminate\Database\Eloquent\Factories\Factory;

class CampaignFactory extends Factory
{
    protected $model = Campaign::class;

    public function definition(): array
    {
        return [
            'user_id' => 1,
            'title' => fake()->sentence(4),
            'description' => fake()->paragraph(2),
            'detailed_content' => fake()->text(1000),
            'goal_amount' => fake()->numberBetween(1000, 100000),
            'current_amount' => 0,
            'deadline' => now()->addMonths(3),
            'status' => 'active',
            'category' => fake()->randomElement(['health', 'education', 'disaster', 'community']),
            'image_url' => fake()->imageUrl(),
            'beneficiary_count' => fake()->numberBetween(10, 1000),
        ];
    }
}
