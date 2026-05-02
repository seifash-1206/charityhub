<div class="bg-white p-8 rounded-lg shadow max-w-2xl mx-auto">
    <h2 class="text-2xl font-bold mb-6">Schedule Your Volunteer Time</h2>

    @if(session()->has('success'))
    <div class="p-4 bg-green-100 text-green-800 rounded mb-6">
        {{ session('success') }}
    </div>
    @endif

    <form wire:submit.prevent="submit" class="space-y-6">
        <!-- Date -->
        <div>
            <label class="block text-sm font-semibold mb-2">Select Date</label>
            <input
                type="date"
                wire:model.live="selectedDate"
                min="{{ now()->addDay()->format('Y-m-d') }}"
                class="w-full px-4 py-2 border rounded">
            @error('selectedDate')
            <span class="text-red-600 text-sm">{{ $message }}</span>
            @enderror
        </div>

        <!-- Hours -->
        <div>
            <label class="block text-sm font-semibold mb-2">Hours to Volunteer</label>
            <div class="flex items-center space-x-4">
                <button type="button" wire:click="$set('hours', Math.max(1, hours - 1))" class="px-4 py-2 bg-gray-200 rounded">−</button>
                <span class="text-xl font-bold w-12 text-center">{{ $hours }}</span>
                <button type="button" wire:click="$set('hours', Math.min(8, hours + 1))" class="px-4 py-2 bg-gray-200 rounded">+</button>
            </div>
        </div>

        <!-- Description -->
        <div>
            <label class="block text-sm font-semibold mb-2">What will you help with? (Optional)</label>
            <textarea
                wire:model="description"
                placeholder="e.g., Data entry, event setup, teaching..."
                class="w-full px-4 py-2 border rounded"
                rows="3"></textarea>
        </div>

        <!-- Conflict Warning -->
        @if($showConflict)
        <div class="p-4 bg-red-100 text-red-800 rounded flex items-center space-x-2">
            <i class="fas fa-exclamation-circle"></i>
            <span>{{ $conflictMessage }}</span>
        </div>
        @endif

        <!-- Submit -->
        <button
            type="submit"
            @disabled($showConflict)
            class="w-full px-6 py-3 bg-blue-600 text-white font-bold rounded hover:bg-blue-700 disabled:opacity-50">
            Schedule Volunteer Time
        </button>
    </form>

    <!-- Calendar Preview -->
    <div class="mt-8 pt-8 border-t">
        <h3 class="text-lg font-bold mb-4">Booked Dates This Month</h3>
        <div class="grid grid-cols-7 gap-2">
            @php
            $daysOfWeek = ['Sun', 'Mon', 'Tue', 'Wed', 'Thu', 'Fri', 'Sat'];
            foreach($daysOfWeek as $day) {
            echo "<div class='text-center font-semibold text-gray-600 py-2'>$day</div>";
            }

            $startDate = now();
            $endDate = now()->addMonth();
            $currentDate = $startDate->copy()->startOfMonth();

            // Fill in days before month starts
            for($i = 0; $i < $currentDate->dayOfWeek; $i++) {
                echo "<div class='text-center py-2 text-gray-300'></div>";
                }

                while($currentDate < $endDate) {
                    $isBooked=in_array($currentDate->format('Y-m-d'), $bookedDates);
                    $class = $isBooked ? 'bg-red-100 text-red-700 font-bold' : 'hover:bg-blue-100';
                    echo "<div class='text-center py-2 $class rounded'>{$currentDate->day}</div>";
                    $currentDate->addDay();
                    }
                    @endphp
        </div>
    </div>
</div>