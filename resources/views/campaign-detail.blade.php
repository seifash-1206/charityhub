@extends('layout')

@section('title', $campaign->title . ' - CharityHub')
@section('description', $campaign->description)
@section('og_title', $campaign->title)
@section('og_description', $campaign->description)
@section('og_image', $campaign->featured_image ? asset('storage/' . $campaign->featured_image) : asset('images/og-image.png'))
@section('og_url', url()->current())

@section('content')
<div class="min-h-screen bg-gray-100">
    <!-- Hero with Image -->
    @if($campaign->featured_image)
    <div class="relative h-96 overflow-hidden">
        <img src="{{ asset('storage/' . $campaign->featured_image) }}" alt="{{ $campaign->title }}" class="w-full h-full object-cover">
        <div class="absolute inset-0 bg-black bg-opacity-40"></div>
    </div>
    @else
    <div class="h-96 bg-gradient-to-r from-green-400 to-blue-500"></div>
    @endif

    <!-- Campaign Details -->
    <div class="max-w-7xl mx-auto px-4 py-12">
        <div class="grid grid-cols-3 gap-8">
            <!-- Main Content -->
            <div class="col-span-2">
                <h1 class="text-4xl font-bold mb-4">{{ $campaign->title }}</h1>

                <!-- Meta -->
                <div class="flex space-x-4 text-gray-600 mb-6">
                    <span><i class="fas fa-user"></i> By {{ $campaign->user->name }}</span>
                    <span><i class="fas fa-calendar"></i> {{ $campaign->created_at->format('M d, Y') }}</span>
                    <span><i class="fas fa-users"></i> {{ $campaign->donations()->where('status', 'completed')->count() }} Donors</span>
                </div>

                <!-- Description -->
                <div class="bg-white p-8 rounded-lg shadow mb-8">
                    <h2 class="text-2xl font-bold mb-4">About This Campaign</h2>
                    <p class="text-gray-700 leading-relaxed">{{ $campaign->description }}</p>
                    @if($campaign->detailed_content)
                    <div class="mt-6 prose">
                        {!! nl2br(e($campaign->detailed_content)) !!}
                    </div>
                    @endif
                </div>

                <!-- Map Section -->
                @if($campaign->latitude && $campaign->longitude)
                <div class="bg-white p-8 rounded-lg shadow mb-8">
                    <h2 class="text-2xl font-bold mb-4">Location</h2>
                    <div id="campaign-map" class="w-full h-96 rounded"></div>
                    @if($campaign->location_name)
                    <p class="mt-4 text-gray-600"><i class="fas fa-map-marker-alt"></i> {{ $campaign->location_name }}</p>
                    @endif
                </div>
                @endif

                <!-- Recent Donations -->
                <div class="bg-white p-8 rounded-lg shadow mb-8">
                    <h2 class="text-2xl font-bold mb-6">Recent Donations</h2>
                    <div class="space-y-4">
                        @forelse($donations as $donation)
                        <div class="flex justify-between items-center pb-4 border-b">
                            <div>
                                <p class="font-semibold">{{ $donation->user->name }}</p>
                                <p class="text-sm text-gray-500">{{ $donation->created_at->diffForHumans() }}</p>
                            </div>
                            <span class="text-lg font-bold text-green-600">${{ number_format($donation->amount, 2) }}</span>
                        </div>
                        @empty
                        <p class="text-gray-500">No donations yet</p>
                        @endforelse
                    </div>
                </div>

                <!-- Impact Reports -->
                @if($impactReports->count() > 0)
                <div class="bg-white p-8 rounded-lg shadow">
                    <h2 class="text-2xl font-bold mb-6">Impact Reports</h2>
                    <div class="space-y-4">
                        @foreach($impactReports as $report)
                        <div class="border rounded-lg p-4 hover:shadow transition">
                            <h3 class="font-bold mb-2">{{ $report->title }}</h3>
                            <p class="text-gray-600 text-sm mb-3">{{ $report->description }}</p>
                            <a href="{{ route('impact-reports.show', [$campaign->slug, $report->id]) }}" class="text-green-600 hover:text-green-700 font-semibold">
                                Read More →
                            </a>
                        </div>
                        @endforeach
                    </div>
                </div>
                @endif
            </div>

            <!-- Sidebar -->
            <div class="space-y-6">
                <!-- Progress Card -->
                <div class="bg-white rounded-lg shadow p-6 sticky top-6">
                    <!-- Amount -->
                    <div class="mb-6">
                        <div class="flex justify-between mb-2">
                            <span class="text-3xl font-bold text-green-600">${{ number_format($campaign->current_amount, 2) }}</span>
                            <span class="text-gray-600">of ${{ number_format($campaign->goal_amount, 2) }}</span>
                        </div>
                        <div class="w-full bg-gray-200 rounded-full h-3">
                            <div class="bg-green-500 h-3 rounded-full transition-all" style="width: {{ min($campaign->getProgressPercentage(), 100) }}%"></div>
                        </div>
                        <p class="text-center mt-2 font-bold text-lg">{{ round($campaign->getProgressPercentage()) }}%</p>
                    </div>

                    <!-- Deadline -->
                    <div class="mb-6 p-4 bg-yellow-50 rounded">
                        <p class="text-sm text-gray-600">Days Remaining</p>
                        <p class="text-3xl font-bold text-yellow-600">{{ $campaign->getDaysRemaining() }}</p>
                    </div>

                    <!-- Stats -->
                    <div class="mb-6 space-y-3">
                        <div class="flex justify-between">
                            <span class="text-gray-600">Donors</span>
                            <span class="font-bold">{{ $campaign->donations()->where('status', 'completed')->distinct('user_id')->count() }}</span>
                        </div>
                        <div class="flex justify-between">
                            <span class="text-gray-600">Volunteers</span>
                            <span class="font-bold">{{ $campaign->volunteers()->count() }}</span>
                        </div>
                    </div>

                    <!-- Donate Button -->
                    @if($campaign->isActive())
                    <a href="{{ route('campaigns.donate', $campaign->slug) }}" class="block w-full px-6 py-3 bg-green-600 text-white text-center font-bold rounded-lg hover:bg-green-700 mb-3 transition">
                        Donate Now
                    </a>
                    @else
                    <button disabled class="block w-full px-6 py-3 bg-gray-400 text-white text-center font-bold rounded-lg opacity-50">
                        Campaign Ended
                    </button>
                    @endif

                    <!-- Volunteer Button -->
                    <a href="{{ route('volunteer.register', $campaign->slug) }}" class="block w-full px-6 py-3 bg-blue-600 text-white text-center font-bold rounded-lg hover:bg-blue-700 transition">
                        Become a Volunteer
                    </a>

                    <!-- Social Share -->
                    <div class="mt-6 pt-6 border-t">
                        <p class="text-sm font-semibold text-gray-600 mb-3">Share This Campaign</p>
                        <div class="flex space-x-3">
                            <a href="https://www.facebook.com/sharer/sharer.php?u={{ urlencode(url()->current()) }}" target="_blank" class="flex-1 p-2 bg-blue-600 text-white text-center rounded hover:bg-blue-700" title="Share on Facebook">
                                <i class="fab fa-facebook"></i>
                            </a>
                            <a href="https://twitter.com/intent/tweet?url={{ urlencode(url()->current()) }}&text={{ urlencode($campaign->title) }}" target="_blank" class="flex-1 p-2 bg-blue-400 text-white text-center rounded hover:bg-blue-500" title="Share on Twitter">
                                <i class="fab fa-twitter"></i>
                            </a>
                            <a href="https://www.linkedin.com/sharing/share-offsite/?url={{ urlencode(url()->current()) }}" target="_blank" class="flex-1 p-2 bg-blue-700 text-white text-center rounded hover:bg-blue-800" title="Share on LinkedIn">
                                <i class="fab fa-linkedin"></i>
                            </a>
                            <button onclick="navigator.clipboard.writeText('{{ url()->current() }}')" class="flex-1 p-2 bg-gray-600 text-white text-center rounded hover:bg-gray-700" title="Copy Link">
                                <i class="fas fa-copy"></i>
                            </button>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

@push('scripts')
<script>
    @if($campaign - > latitude && $campaign - > longitude)
    const map = new google.maps.Map(document.getElementById('campaign-map'), {
        zoom: 15,
        center: {
            lat: {
                {
                    $campaign - > latitude
                }
            },
            lng: {
                {
                    $campaign - > longitude
                }
            }
        }
    });

    new google.maps.Marker({
        position: {
            lat: {
                {
                    $campaign - > latitude
                }
            },
            lng: {
                {
                    $campaign - > longitude
                }
            }
        },
        map: map,
        title: '{{ $campaign->location_name }}'
    });
    @endif
</script>
@endpush
@endsection