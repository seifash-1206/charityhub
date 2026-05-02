@extends('layout')

@section('title', $report->title . ' - ' . $campaign->title)
@section('description', $report->description)

@section('content')
<div class="min-h-screen bg-gray-100 py-12">
    <div class="max-w-4xl mx-auto px-4">
        <!-- Header -->
        <div class="bg-white rounded-lg shadow p-8 mb-8">
            <div class="mb-6">
                <a href="{{ route('campaigns.show', $campaign->slug) }}" class="text-green-600 hover:text-green-700">
                    ← Back to {{ $campaign->title }}
                </a>
            </div>

            <h1 class="text-4xl font-bold mb-4">{{ $report->title }}</h1>
            <div class="flex space-x-6 text-gray-600 mb-6">
                <span><i class="fas fa-user"></i> By {{ $report->user->name }}</span>
                <span><i class="fas fa-calendar"></i> {{ $report->created_at->format('M d, Y') }}</span>
                <span><i class="fas fa-eye"></i> {{ $report->views }} views</span>
            </div>

            <!-- Stats -->
            <div class="grid grid-cols-3 gap-4 mb-6">
                <div class="bg-blue-50 p-4 rounded">
                    <p class="text-sm text-gray-600">Beneficiaries</p>
                    <p class="text-2xl font-bold text-blue-600">{{ $report->beneficiary_count }}</p>
                </div>
                <div class="bg-green-50 p-4 rounded">
                    <p class="text-sm text-gray-600">Impact Score</p>
                    <p class="text-2xl font-bold text-green-600">{{ $report->impact_score }}/100</p>
                </div>
                <div class="bg-purple-50 p-4 rounded">
                    <p class="text-sm text-gray-600">Amount Raised</p>
                    <p class="text-2xl font-bold text-purple-600">${{ number_format($campaign->donations()->where('status', 'completed')->sum('amount'), 0) }}</p>
                </div>
            </div>

            <!-- Description -->
            <div class="prose max-w-none">
                <p class="text-lg text-gray-700">{{ $report->description }}</p>
            </div>
        </div>

        <!-- Content -->
        <div class="bg-white rounded-lg shadow p-8 mb-8">
            <div class="prose max-w-none">
                {!! nl2br(e($report->content)) !!}
            </div>
        </div>

        <!-- Gallery -->
        @if($galleries->count() > 0)
        <div class="bg-white rounded-lg shadow p-8">
            <h2 class="text-2xl font-bold mb-6">Photo Gallery</h2>
            <div class="grid grid-cols-3 gap-6">
                @foreach($galleries as $gallery)
                <div class="rounded-lg overflow-hidden shadow hover:shadow-lg transition">
                    <img
                        src="{{ asset('storage/' . $gallery->image_path) }}"
                        alt="{{ $gallery->caption }}"
                        class="w-full h-48 object-cover hover:scale-105 transition">
                    @if($gallery->caption)
                    <div class="p-4 bg-gray-50">
                        <p class="text-sm text-gray-600">{{ $gallery->caption }}</p>
                    </div>
                    @endif
                </div>
                @endforeach
            </div>
        </div>
        @endif

        <!-- Related Reports -->
        @php
        $relatedReports = $campaign->impactReports()
        ->where('status', 'published')
        ->where('id', '!=', $report->id)
        ->latest()
        ->limit(3)
        ->get();
        @endphp

        @if($relatedReports->count() > 0)
        <div class="mt-12">
            <h2 class="text-2xl font-bold mb-6">More Impact Reports</h2>
            <div class="grid grid-cols-3 gap-6">
                @foreach($relatedReports as $related)
                <a href="{{ route('impact-reports.show', [$campaign->slug, $related->id]) }}" class="bg-white rounded-lg shadow hover:shadow-lg transition p-6">
                    <h3 class="font-bold mb-2">{{ $related->title }}</h3>
                    <p class="text-sm text-gray-600 line-clamp-2">{{ $related->description }}</p>
                </a>
                @endforeach
            </div>
        </div>
        @endif
    </div>
</div>
@endsection