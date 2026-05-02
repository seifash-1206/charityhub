# Real-Time Features with Livewire

## Overview
CharityHub implements real-time campaign progress and donation feeds using Laravel Livewire.

## Components

### LiveCampaignProgress
Live progress bar and donation stats for campaign pages.

**Props:**
```php
@livewire('live-campaign-progress', ['campaign' => $campaign])
```

**Features:**
- Real-time progress percentage
- Recent 5 donations feed
- Total donor count
- Refresh button for manual updates

**Polling (optional):**
```blade
@livewire('live-campaign-progress', ['campaign' => $campaign], key('campaign-' . $campaign->id))
```

### LiveDonationFeed
Scrollable feed of recent donations with pagination.

**Props:**
```php
@livewire('live-donation-feed', ['campaignId' => $campaign->id])
```

**Features:**
- Auto-loads 10 donations per page
- Donor name and amount
- Time elapsed display
- "Load More" pagination button
- Smooth animations on new entries

## Installation

### 1. Install Livewire
```bash
composer require livewire/livewire
php artisan livewire:publish
```

### 2. Publish Configuration
```bash
php artisan vendor:publish --provider="Livewire\LivewireServiceProvider"
```

### 3. Add to Blade Layout
```blade
<!DOCTYPE html>
<html>
<head>
    @livewireStyles
</head>
<body>
    {{ $slot }}
    @livewireScripts
</body>
</html>
```

## Usage Examples

### Campaign Detail Page
```blade
<div class="grid grid-cols-3 gap-6">
    <div class="col-span-2">
        @livewire('live-campaign-progress', ['campaign' => $campaign])
    </div>
    <div>
        {{-- Campaign details --}}
    </div>
</div>
```

### Campaign List Page
```blade
@foreach($campaigns as $campaign)
    <div class="card">
        <h3>{{ $campaign->title }}</h3>
        @livewire('live-campaign-progress', ['campaign' => $campaign], key('campaign-' . $campaign->id))
    </div>
@endforeach
```

## Real-Time Updates via Broadcasting (Optional)

For true real-time without polling:

### 1. Configure Broadcasting
```env
BROADCAST_DRIVER=pusher
PUSHER_APP_ID=
PUSHER_APP_KEY=
PUSHER_APP_SECRET=
PUSHER_APP_CLUSTER=mt1
```

### 2. Create Broadcast Event
```php
class DonationReceived implements ShouldBroadcast
{
    use Dispatchable, InteractsWithSockets, SerializesModels;

    public function broadcastOn(): array
    {
        return [
            new Channel('campaigns.'.$this->donation->campaign_id),
        ];
    }
}
```

### 3. Listen in Blade
```blade
<script src="https://js.pusher.com/7.0/pusher.min.js"></script>
<script>
    Pusher.logToConsole = true;
    var pusher = new Pusher('{{ config("pusher.key") }}', {
        cluster: '{{ config("pusher.cluster") }}'
    });
    var channel = pusher.subscribe('campaigns.{{ $campaign->id }}');
    channel.bind('DonationReceived', function(data) {
        console.log('New donation!', data);
        // Update UI
    });
</script>
```

## Performance Tips

1. **Polling Interval**: Default is request-based. Adjust in component:
```php
public $pollMilliseconds = 5000; // 5 seconds
```

2. **Lazy Loading**: Use wire:model.defer for better performance
```blade
<input wire:model.defer="searchTerm">
```

3. **Limit Results**: Always paginate/limit database queries
```php
->limit(10)->get()
```

4. **Cache Stats**: Cache computed values
```php
$this->progressPercentage = Cache::remember('progress_'.$this->campaign->id, 60, function() {
    return $this->campaign->getProgressPercentage();
});
```

## Testing

```php
use Livewire\Livewire;

Livewire::test('live-campaign-progress')
    ->assertSee('Progress')
    ->call('updateStats')
    ->assertSee('Donors');
```
