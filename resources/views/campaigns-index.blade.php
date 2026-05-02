@extends('layout')

@section('title', 'All Campaigns - CharityHub')
@section('description', 'Browse and support active campaigns making a real difference')

@section('content')
<div class="min-h-screen bg-gray-100">
    <!-- Header -->
    <section class="bg-white py-12 border-b">
        <div class="max-w-7xl mx-auto px-4">
            <h1 class="text-4xl font-bold mb-4">All Campaigns</h1>
            <p class="text-gray-600 text-lg">Explore {{ \App\Models\Campaign::where('status', 'active')->count() }} active campaigns making a real impact</p>
        </div>
    </section>

    <!-- Filters & Campaigns -->
    <section class="py-12">
        <div class="max-w-7xl mx-auto px-4">
            <!-- Filter -->
            <div class="mb-8">
                <form method="GET" class="flex space-x-4">
                    <input type="text" name="search" placeholder="Search campaigns..." class="px-4 py-2 border rounded w-full" value="{{ request('search') }}">
                    <select name="category" class="px-4 py-2 border rounded">
                        <option value="">All Categories</option>
                        <option value="education" {{ request('category') === 'education' ? 'selected' : '' }}>Education</option>
                        <option value="health" {{ request('category') === 'health' ? 'selected' : '' }}>Health</option>
                        <option value="disaster" {{ request('category') === 'disaster' ? 'selected' : '' }}>Disaster Relief</option>
                        <option value="environment" {{ request('category') === 'environment' ? 'selected' : '' }}>Environment</option>
                    </select>
                    <button type="submit" class="px-6 py-2 bg-green-600 text-white rounded hover:bg-green-700">Search</button>
                </form>
            </div>

            <!-- Campaigns Grid -->
            <div class="grid grid-cols-3 gap-8">
                @forelse($campaigns as $campaign)
                <div class="bg-white rounded-lg overflow-hidden shadow hover:shadow-lg transition">
                    @if($campaign->featured_image)
                    <img src="{{ asset('storage/' . $campaign->featured_image) }}" alt="{{ $campaign->title }}" class="w-full h-48 object-cover">
                    @else
                    <div class="w-full h-48 bg-gradient-to-r from-green-400 to-blue-500"></div>
                    @endif

                    <div class="p-6">
                        <span class="inline-block px-3 py-1 bg-green-100 text-green-800 rounded text-sm font-semibold mb-2">{{ ucfirst($campaign->category) }}</span>

                        <h3 class="text-xl font-bold mb-2">{{ $campaign->title }}</h3>
                        <p class="text-gray-600 mb-4 line-clamp-2">{{ $campaign->description }}</p>

                        <!-- Progress -->
                        <div class="mb-4">
                            <div class="flex justify-between text-sm mb-2">
                                <span class="font-semibold">${{ number_format($campaign->current_amount, 2) }}</span>
                                <span class="text-gray-600">${{ number_format($campaign->goal_amount, 2) }}</span>
                            </div>
                            <div class="w-full bg-gray-200 rounded-full h-2">
                                <div class="bg-green-500 h-2 rounded-full" style="width: {{ min($campaign->getProgressPercentage(), 100) }}%"></div>
                            </div>
                            <div class="text-right text-sm text-gray-500 mt-1">{{ round($campaign->getProgressPercentage()) }}%</div>
                        </div>

                        <div class="flex justify-between items-center text-sm text-gray-500 mb-4">
                            <span><i class="fas fa-calendar"></i> {{ $campaign->getDaysRemaining() }} days</span>
                            <span><i class="fas fa-users"></i> {{ $campaign->donations()->where('status', 'completed')->count() }}</span>
                        </div>

                        <a href="{{ route('campaigns.show', $campaign->slug) }}" class="block text-center px-4 py-2 bg-green-600 text-white rounded hover:bg-green-700 transition">
                            View Details
                        </a>
                    </div>
                </div>
                @empty
                <div class="col-span-3 text-center py-12">
                    <p class="text-gray-500 text-lg">No campaigns found</p>
                </div>
                @endforelse
            </div>

            <!-- Pagination -->
            <div class="mt-12">
                {{ $campaigns->links() }}
            </div>
        </div>
    </section>
</div>
@endsection