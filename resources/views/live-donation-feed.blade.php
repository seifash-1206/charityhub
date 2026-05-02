<div class="bg-white rounded-lg shadow p-6">
    <h3 class="text-xl font-bold text-gray-800 mb-4">Live Donation Feed</h3>

    @if(count($donations) > 0)
    <div class="space-y-3 max-h-96 overflow-y-auto">
        @foreach($donations as $index => $donation)
        <div class="border-l-4 border-green-500 bg-green-50 p-4 rounded animate-fadeIn"
            style="animation-delay: {{ $index * 0.1 }}s">
            <div class="flex justify-between items-start">
                <div>
                    <p class="font-semibold text-gray-800">{{ $donation['donor_name'] }}</p>
                    <p class="text-sm text-gray-600 mt-1">{{ $donation['time_ago'] }}</p>
                </div>
                <span class="text-lg font-bold text-green-600">+{{ $donation['amount'] }} {{ $donation['currency'] }}</span>
            </div>
            <p class="text-xs text-gray-500 mt-2">ID: {{ $donation['id'] }}</p>
        </div>
        @endforeach
    </div>

    @if(count($donations) >= 10)
    <button wire:click="loadMore" class="w-full mt-4 px-4 py-2 bg-blue-500 hover:bg-blue-600 text-white font-semibold rounded transition-colors">
        Load More Donations
    </button>
    @endif
    @else
    <div class="text-center py-8 text-gray-500">
        <p>No donations yet. Be the first to donate!</p>
    </div>
    @endif
</div>

<style>
    @keyframes fadeIn {
        from {
            opacity: 0;
            transform: translateX(-20px);
        }

        to {
            opacity: 1;
            transform: translateX(0);
        }
    }

    .animate-fadeIn {
        animation: fadeIn 0.5s ease-out forwards;
    }
</style>