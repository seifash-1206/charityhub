<div class="bg-gradient-to-r from-green-50 to-blue-50 rounded-lg p-6 shadow-sm">
    <div class="mb-6">
        <h3 class="text-2xl font-bold text-gray-800 mb-2">Campaign Progress</h3>
        <p class="text-gray-600">{{ $campaign->title }}</p>
    </div>

    <div class="mb-6">
        <div class="flex justify-between items-center mb-2">
            <span class="text-sm font-semibold text-gray-700">Progress</span>
            <span class="text-sm font-bold text-green-600">{{ round($progressPercentage) }}%</span>
        </div>
        <div class="w-full bg-gray-200 rounded-full h-3">
            <div class="bg-gradient-to-r from-green-400 to-blue-500 h-3 rounded-full transition-all duration-500"
                style="width: {{ $progressPercentage }}%"></div>
        </div>
    </div>

    <div class="grid grid-cols-3 gap-4 mb-6">
        <div class="bg-white rounded p-4 text-center">
            <p class="text-gray-600 text-sm">Raised</p>
            <p class="text-2xl font-bold text-green-600">{{ $campaign->current_amount }} {{ $campaign->currency ?? 'USD' }}</p>
        </div>
        <div class="bg-white rounded p-4 text-center">
            <p class="text-gray-600 text-sm">Goal</p>
            <p class="text-2xl font-bold text-blue-600">{{ $campaign->goal_amount }} {{ $campaign->currency ?? 'USD' }}</p>
        </div>
        <div class="bg-white rounded p-4 text-center">
            <p class="text-gray-600 text-sm">Donors</p>
            <p class="text-2xl font-bold text-purple-600">{{ $totalDonors }}</p>
        </div>
    </div>

    <div class="mb-4">
        <h4 class="font-semibold text-gray-800 mb-4">Recent Donations</h4>
        @if(count($recentDonations) > 0)
        <div class="space-y-3">
            @foreach($recentDonations as $donation)
            <div class="bg-white rounded p-3 flex justify-between items-center hover:shadow-md transition-shadow">
                <div>
                    <p class="font-medium text-gray-800">{{ $donation['donor'] }}</p>
                    <p class="text-xs text-gray-500">{{ $donation['time'] }}</p>
                </div>
                <span class="text-lg font-bold text-green-600">+{{ $donation['amount'] }} {{ $donation['currency'] }}</span>
            </div>
            @endforeach
        </div>
        @else
        <p class="text-gray-500 text-center py-4">No donations yet</p>
        @endif
    </div>

    <button wire:click="updateStats" class="w-full bg-blue-500 hover:bg-blue-600 text-white font-semibold py-2 rounded transition-colors">
        Refresh Stats
    </button>
</div>