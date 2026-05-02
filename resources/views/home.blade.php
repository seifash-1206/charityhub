@extends('layout')

@section('title', 'CharityHub - Make a Real Impact')
@section('description', 'Support nonprofits through donations, volunteering, and making a real difference in your community')

@section('content')
<div class="min-h-screen">
    <!-- Hero Section -->
    <section class="bg-gradient-to-r from-green-600 to-blue-600 text-white py-20">
        <div class="max-w-7xl mx-auto px-4 text-center">
            <h1 class="text-5xl font-bold mb-6">Make a Real Impact</h1>
            <p class="text-2xl mb-8">Support nonprofits, donate, volunteer, and change lives</p>
            <div class="flex space-x-4 justify-center">
                <a href="{{ route('campaigns.index') }}" class="px-8 py-3 bg-white text-green-600 font-bold rounded-lg hover:bg-gray-100">
                    Explore Campaigns
                </a>
                @guest
                <a href="/register" class="px-8 py-3 bg-yellow-500 text-white font-bold rounded-lg hover:bg-yellow-600">
                    Join Us Today
                </a>
                @endguest
            </div>
        </div>
    </section>

    <!-- Features Section -->
    <section class="py-16 bg-white">
        <div class="max-w-7xl mx-auto px-4">
            <h2 class="text-4xl font-bold text-center mb-12">How It Works</h2>
            <div class="grid grid-cols-3 gap-8">
                <div class="text-center p-6 border rounded-lg hover:shadow-lg transition">
                    <div class="text-4xl mb-4">💰</div>
                    <h3 class="text-xl font-bold mb-2">Donate</h3>
                    <p class="text-gray-600">Support campaigns and see your impact directly on the ground</p>
                </div>
                <div class="text-center p-6 border rounded-lg hover:shadow-lg transition">
                    <div class="text-4xl mb-4">👥</div>
                    <h3 class="text-xl font-bold mb-2">Volunteer</h3>
                    <p class="text-gray-600">Give your time and skills to make a difference</p>
                </div>
                <div class="text-center p-6 border rounded-lg hover:shadow-lg transition">
                    <div class="text-4xl mb-4">📊</div>
                    <h3 class="text-xl font-bold mb-2">Track Impact</h3>
                    <p class="text-gray-600">See real-time impact reports and progress updates</p>
                </div>
            </div>
        </div>
    </section>

    <!-- Featured Campaigns -->
    <section class="py-16 bg-gray-100">
        <div class="max-w-7xl mx-auto px-4">
            <h2 class="text-4xl font-bold mb-8">Featured Campaigns</h2>
            <div class="grid grid-cols-3 gap-8">
                @php
                $campaigns = \App\Models\Campaign::where('status', 'active')
                ->orderBy('created_at', 'desc')
                ->limit(3)
                ->get();
                @endphp

                @forelse($campaigns as $campaign)
                <div class="bg-white rounded-lg overflow-hidden shadow hover:shadow-lg transition">
                    @if($campaign->featured_image)
                    <img src="{{ asset('storage/' . $campaign->featured_image) }}" alt="{{ $campaign->title }}" class="w-full h-48 object-cover">
                    @else
                    <div class="w-full h-48 bg-gradient-to-r from-green-400 to-blue-500"></div>
                    @endif
                    <div class="p-6">
                        <h3 class="text-xl font-bold mb-2">{{ $campaign->title }}</h3>
                        <p class="text-gray-600 mb-4 line-clamp-2">{{ $campaign->description }}</p>

                        <!-- Progress Bar -->
                        <div class="mb-4">
                            <div class="flex justify-between text-sm mb-2">
                                <span class="font-semibold">${{ number_format($campaign->current_amount, 2) }}</span>
                                <span class="text-gray-600">${{ number_format($campaign->goal_amount, 2) }}</span>
                            </div>
                            <div class="w-full bg-gray-200 rounded-full h-2">
                                <div class="bg-green-500 h-2 rounded-full" style="width: {{ $campaign->getProgressPercentage() }}%"></div>
                            </div>
                        </div>

                        <div class="flex justify-between items-center text-sm text-gray-500 mb-4">
                            <span>{{ $campaign->getDaysRemaining() }} days left</span>
                            <span>{{ $campaign->donations()->where('status', 'completed')->count() }} donors</span>
                        </div>

                        <a href="{{ route('campaigns.show', $campaign->slug) }}" class="block text-center px-4 py-2 bg-green-600 text-white rounded hover:bg-green-700">
                            View Campaign
                        </a>
                    </div>
                </div>
                @empty
                <p class="text-gray-500 col-span-3 text-center">No campaigns yet</p>
                @endforelse
            </div>

            <div class="text-center mt-8">
                <a href="{{ route('campaigns.index') }}" class="px-8 py-3 bg-green-600 text-white font-bold rounded-lg hover:bg-green-700">
                    View All Campaigns →
                </a>
            </div>
        </div>
    </section>

    <!-- Stats Section -->
    <section class="py-16 bg-white">
        <div class="max-w-7xl mx-auto px-4">
            <h2 class="text-4xl font-bold text-center mb-12">Our Impact</h2>
            <div class="grid grid-cols-4 gap-8 text-center">
                <div>
                    <div class="text-4xl font-bold text-green-600">{{ \App\Models\Campaign::count() }}</div>
                    <p class="text-gray-600 mt-2">Campaigns</p>
                </div>
                <div>
                    <div class="text-4xl font-bold text-blue-600">{{ \App\Models\Donation::where('status', 'completed')->count() }}</div>
                    <p class="text-gray-600 mt-2">Donations</p>
                </div>
                <div>
                    <div class="text-4xl font-bold text-purple-600">{{ \App\Models\User::count() }}</div>
                    <p class="text-gray-600 mt-2">Community Members</p>
                </div>
                <div>
                    <div class="text-4xl font-bold text-yellow-600">${{ number_format(\App\Models\Donation::where('status', 'completed')->sum('amount'), 0) }}</div>
                    <p class="text-gray-600 mt-2">Raised</p>
                </div>
            </div>
        </div>
    </section>

    <!-- CTA Section -->
    <section class="py-16 bg-gradient-to-r from-green-600 to-blue-600 text-white">
        <div class="max-w-7xl mx-auto px-4 text-center">
            <h2 class="text-4xl font-bold mb-6">Ready to Make a Difference?</h2>
            <p class="text-xl mb-8">Join thousands of donors and volunteers changing lives today</p>
            @guest
            <a href="/register" class="inline-block px-8 py-3 bg-white text-green-600 font-bold rounded-lg hover:bg-gray-100">
                Get Started Now
            </a>
            @else
            <a href="{{ route('campaigns.index') }}" class="inline-block px-8 py-3 bg-white text-green-600 font-bold rounded-lg hover:bg-gray-100">
                Explore Campaigns
            </a>
            @endguest
        </div>
    </section>
</div>
@endsection