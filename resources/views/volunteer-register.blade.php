@extends('layout')

@section('title', 'Volunteer for ' . $campaign->title . ' - CharityHub')

@section('content')
<div class="min-h-screen bg-gray-100 py-12">
    <div class="max-w-4xl mx-auto px-4">
        <div class="bg-white rounded-lg shadow p-8 mb-8">
            <h1 class="text-3xl font-bold mb-4">Volunteer for {{ $campaign->title }}</h1>
            <p class="text-gray-600 mb-6">Join our team and help make a real difference. Choose when and how much time you want to contribute.</p>

            <!-- Registration Info -->
            <div class="bg-blue-50 p-6 rounded-lg mb-8">
                <h2 class="text-lg font-bold mb-4">Why Volunteer With Us?</h2>
                <ul class="space-y-3">
                    <li class="flex items-start space-x-3">
                        <i class="fas fa-check text-green-600 mt-1"></i>
                        <span>Flexible scheduling - choose your own hours</span>
                    </li>
                    <li class="flex items-start space-x-3">
                        <i class="fas fa-check text-green-600 mt-1"></i>
                        <span>Make a direct impact on the community</span>
                    </li>
                    <li class="flex items-start space-x-3">
                        <i class="fas fa-check text-green-600 mt-1"></i>
                        <span>Track your volunteer hours and impact</span>
                    </li>
                    <li class="flex items-start space-x-3">
                        <i class="fas fa-check text-green-600 mt-1"></i>
                        <span>Receive volunteer certificates</span>
                    </li>
                </ul>
            </div>

            <!-- Volunteer Form -->
            <div class="mb-8">
                <h2 class="text-xl font-bold mb-6">Register as a Volunteer</h2>
                <form method="POST" action="/api/campaigns/{{ $campaign->id }}/volunteer" class="space-y-6">
                    @csrf

                    <!-- Skills -->
                    <div>
                        <label class="block text-sm font-semibold mb-2">Your Skills</label>
                        <textarea
                            name="skills"
                            placeholder="e.g., Teaching, Data Entry, Event Planning, Photography..."
                            class="w-full px-4 py-2 border rounded"
                            rows="3"></textarea>
                    </div>

                    <!-- Availability -->
                    <div>
                        <label class="block text-sm font-semibold mb-2">Your Availability</label>
                        <div class="space-y-2">
                            <label class="flex items-center">
                                <input type="checkbox" name="availability" value="weekdays" class="mr-2"> Weekdays
                            </label>
                            <label class="flex items-center">
                                <input type="checkbox" name="availability" value="weekends" class="mr-2"> Weekends
                            </label>
                            <label class="flex items-center">
                                <input type="checkbox" name="availability" value="flexible" class="mr-2"> Flexible
                            </label>
                        </div>
                    </div>

                    <button type="submit" class="w-full px-6 py-3 bg-green-600 text-white font-bold rounded-lg hover:bg-green-700">
                        Register as Volunteer
                    </button>
                </form>
            </div>
        </div>

        <!-- Schedule Section -->
        <div class="bg-white rounded-lg shadow p-8">
            @auth
            <h2 class="text-xl font-bold mb-6">Schedule Your Time</h2>
            @livewire('volunteer-schedule-form', ['campaign' => $campaign])
            @else
            <p class="text-gray-600">
                <a href="/login" class="text-blue-600 hover:text-blue-700 font-semibold">Log in</a> to schedule your volunteer time.
            </p>
            @endauth
        </div>
    </div>
</div>
@endsection