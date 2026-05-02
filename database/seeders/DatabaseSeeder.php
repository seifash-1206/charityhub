<?php

namespace Database\Seeders;

use App\Models\Campaign;
use App\Models\User;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        $admin = User::factory()->create([
            'name' => 'Admin User',
            'email' => 'admin@charityhub.local',
            'role' => 'admin',
            'is_active' => true,
        ]);

        User::factory(10)->create(['role' => 'donor']);
        User::factory(10)->create(['role' => 'volunteer']);

        Campaign::factory(5)->create(['user_id' => $admin->id, 'status' => 'active']);
    }
}
