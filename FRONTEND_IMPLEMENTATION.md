# CharityHub - Frontend Implementation Guide

## Overview

CharityHub frontend is built with:
- **Laravel Blade** - Server-side templating
- **Tailwind CSS** - Utility-first styling
- **Alpine.js** - Interactive components
- **Livewire** - Real-time interactions
- **Stripe.js** - Payment handling

---

## File Structure

```
resources/
├── views/
│   ├── layout.blade.php          # Master template
│   ├── navigation.blade.php      # Top navbar
│   ├── footer.blade.php          # Footer
│   ├── home.blade.php            # Homepage
│   ├── campaigns-index.blade.php # Campaign listing
│   ├── campaign-detail.blade.php # Campaign page
│   ├── donation-form.blade.php   # Donation page
│   ├── volunteer-register.blade.php    # Volunteer form
│   ├── volunteer-schedule-form.blade.php # Livewire schedule
│   └── impact-report-detail.blade.php  # Report page
├── css/
│   └── app.css                   # Custom styles
└── js/
    └── app.js                    # Client scripts

app/
├── Http/Controllers/
│   ├── PublicCampaignController.php
│   ├── PublicImpactReportController.php
│   ├── PublicVolunteerController.php
└── Livewire/
    └── VolunteerScheduleForm.php # Scheduling component
```

---

## Key Features

### 1. Campaign Listing
**File:** `resources/views/campaigns-index.blade.php`

Features:
- Paginated campaign grid (12 per page)
- Filter by status (active, completed)
- Sort options (newest, deadline, progress)
- Search functionality
- Campaign cards with progress bars

```php
// Display campaign
<div class="bg-white rounded-lg shadow hover:shadow-lg transition">
    <img src="{{ $campaign->featured_image }}" alt="{{ $campaign->title }}" 
         class="w-full h-48 object-cover rounded-t-lg">
    
    <div class="p-4">
        <h3 class="font-bold text-lg">{{ $campaign->title }}</h3>
        
        <!-- Progress bar -->
        <div class="mt-2 bg-gray-200 rounded-full h-2">
            <div class="bg-green-500 h-2 rounded-full" 
                 style="width: {{ $campaign->getProgressPercentage() }}%"></div>
        </div>
        
        <p class="text-sm text-gray-600 mt-1">
            ${{ number_format($campaign->current_amount) }} / ${{ number_format($campaign->goal_amount) }}
        </p>
        
        <a href="/campaigns/{{ $campaign->slug }}" class="btn-primary mt-4">
            View Campaign
        </a>
    </div>
</div>
```

### 2. Campaign Detail Page
**File:** `resources/views/campaign-detail.blade.php`

Features:
- Campaign hero image
- Progress tracking
- Google Maps integration
- Recent donations feed
- Volunteer information
- Impact reports section
- Social sharing buttons

```php
// Map integration
<div id="map" style="height: 400px;" class="rounded-lg"></div>

<script>
    const map = new google.maps.Map(document.getElementById('map'), {
        center: { 
            lat: {{ $campaign->latitude }}, 
            lng: {{ $campaign->longitude }} 
        },
        zoom: 15
    });
    
    new google.maps.Marker({
        position: { 
            lat: {{ $campaign->latitude }}, 
            lng: {{ $campaign->longitude }} 
        },
        map: map,
        title: "{{ $campaign->title }}"
    });
</script>
```

### 3. Donation Form
**File:** `resources/views/donation-form.blade.php`

Features:
- Preset donation amounts ($25, $50, $100, $500)
- Custom amount input
- One-time vs recurring option
- Stripe card element
- Anonymous donation option

```php
// Stripe integration
<form id="payment-form">
    <div id="card-element"></div>
    
    <button type="submit" class="btn-primary w-full mt-4">
        Donate ${{ $amount }}
    </button>
</form>

<script>
const stripe = Stripe('{{ config("services.stripe.public_key") }}');
const elements = stripe.elements();
const cardElement = elements.create('card');
cardElement.mount('#card-element');

document.getElementById('payment-form').addEventListener('submit', async (e) => {
    e.preventDefault();
    
    const { paymentMethod, error } = await stripe.createPaymentMethod({
        type: 'card',
        card: cardElement
    });
    
    if (error) {
        console.error(error.message);
    } else {
        // Send to backend
        fetch('/api/donations', {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify({
                campaign_id: {{ $campaign->id }},
                amount: {{ $amount }},
                payment_method_id: paymentMethod.id,
                idempotency_key: generateUUID()
            })
        })
        .then(r => r.json())
        .then(data => {
            if (data.success) {
                alert('Thank you for your donation!');
            }
        });
    }
});
</script>
```

### 4. Volunteer Scheduling
**File:** `app/Livewire/VolunteerScheduleForm.php`

Features:
- Interactive calendar view
- Conflict detection
- Date validation
- Hour tracking

```php
// Livewire component
<?php

namespace App\Livewire;

use Livewire\Component;
use App\Models\VolunteerSchedule;

class VolunteerScheduleForm extends Component
{
    public $campaign;
    public $volunteer;
    public $selectedDate;
    public $hours = 4;
    public $conflicts = [];
    
    public function checkForConflict()
    {
        $this->conflicts = VolunteerSchedule::where('volunteer_id', $this->volunteer->id)
            ->where('campaign_id', $this->campaign->id)
            ->where('schedule_date', $this->selectedDate)
            ->pluck('hours')
            ->toArray();
    }
    
    public function submit()
    {
        $this->checkForConflict();
        
        if (!empty($this->conflicts)) {
            $this->addError('date', 'You already have a schedule for this date');
            return;
        }
        
        VolunteerSchedule::create([
            'volunteer_id' => $this->volunteer->id,
            'campaign_id' => $this->campaign->id,
            'schedule_date' => $this->selectedDate,
            'hours' => $this->hours,
            'status' => 'scheduled'
        ]);
        
        $this->dispatch('scheduleCreated');
    }
    
    public function render()
    {
        return view('livewire.volunteer-schedule-form');
    }
}
?>
```

### 5. Impact Reports
**File:** `resources/views/impact-report-detail.blade.php`

Features:
- Report statistics (beneficiaries, impact score)
- Photo gallery with captions
- Related reports suggestions
- Share functionality

```php
<!-- Gallery -->
<div class="grid grid-cols-3 gap-4 mt-6">
    @foreach($report->galleries as $gallery)
        <div class="relative group">
            <img src="{{ $gallery->image_path }}" alt="{{ $gallery->caption }}" 
                 class="w-full h-40 object-cover rounded">
            <p class="text-sm text-gray-600 mt-2">{{ $gallery->caption }}</p>
        </div>
    @endforeach
</div>

<!-- Stats -->
<div class="grid grid-cols-3 gap-4 mt-8">
    <div class="bg-blue-50 p-4 rounded">
        <p class="text-2xl font-bold">{{ $report->beneficiary_count }}</p>
        <p class="text-gray-600">Beneficiaries</p>
    </div>
    <div class="bg-green-50 p-4 rounded">
        <p class="text-2xl font-bold">{{ $report->impact_score }}/100</p>
        <p class="text-gray-600">Impact Score</p>
    </div>
    <div class="bg-purple-50 p-4 rounded">
        <p class="text-2xl font-bold">{{ $report->views }}</p>
        <p class="text-gray-600">Views</p>
    </div>
</div>
```

### 6. Homepage
**File:** `resources/views/home.blade.php`

Features:
- Hero section with CTA
- Feature highlights
- Featured campaigns
- Statistics section
- Call-to-action buttons

```php
<!-- Hero -->
<section class="bg-gradient-to-r from-green-600 to-blue-600 text-white py-20">
    <div class="container mx-auto text-center">
        <h1 class="text-5xl font-bold mb-4">Change Lives Through Giving</h1>
        <p class="text-xl mb-8">Join thousands making real impact in their communities</p>
        <a href="/campaigns" class="btn-white text-lg">Explore Campaigns</a>
    </div>
</section>

<!-- Featured Campaigns -->
<section class="py-16">
    <div class="container mx-auto">
        <h2 class="text-3xl font-bold mb-8">Featured Campaigns</h2>
        <div class="grid grid-cols-1 md:grid-cols-3 gap-8">
            @foreach($featured as $campaign)
                @include('campaign-card', ['campaign' => $campaign])
            @endforeach
        </div>
    </div>
</section>

<!-- Stats -->
<section class="bg-gray-100 py-16">
    <div class="container mx-auto grid grid-cols-4 gap-8 text-center">
        <div>
            <p class="text-4xl font-bold text-green-600">{{ $stats['campaigns'] }}</p>
            <p class="text-gray-600">Active Campaigns</p>
        </div>
        <div>
            <p class="text-4xl font-bold text-green-600">${{ number_format($stats['raised']) }}</p>
            <p class="text-gray-600">Raised</p>
        </div>
        <div>
            <p class="text-4xl font-bold text-green-600">{{ $stats['donors'] }}</p>
            <p class="text-gray-600">Donors</p>
        </div>
        <div>
            <p class="text-4xl font-bold text-green-600">{{ $stats['volunteers'] }}</p>
            <p class="text-gray-600">Volunteers</p>
        </div>
    </div>
</section>
```

---

## Styling Guide

### Color Scheme
```css
/* Primary Colors */
--green: #10b981    /* Donation/Action */
--blue: #3b82f6     /* Information */
--gray: #6b7280     /* Text/Background */

/* Semantic Colors */
--success: #10b981
--warning: #f59e0b
--danger: #ef4444
--info: #3b82f6
```

### Component Classes
```html
<!-- Buttons -->
<button class="btn-primary">Primary</button>
<button class="btn-secondary">Secondary</button>
<button class="btn-success">Success</button>
<button class="btn-danger">Danger</button>

<!-- Cards -->
<div class="card">
    <div class="card-header">Title</div>
    <div class="card-body">Content</div>
    <div class="card-footer">Footer</div>
</div>

<!-- Forms -->
<div class="form-group">
    <label class="form-label">Email</label>
    <input type="email" class="form-control">
    <span class="form-error">Error message</span>
</div>

<!-- Alerts -->
<div class="alert alert-success">Success message</div>
<div class="alert alert-danger">Error message</div>
```

---

## Responsive Design

### Breakpoints
```
xs: 320px   (Mobile)
sm: 640px   (Tablet)
md: 768px   (Small Desktop)
lg: 1024px  (Desktop)
xl: 1280px  (Wide)
2xl: 1536px (Ultra-wide)
```

### Grid Examples
```html
<!-- Single column on mobile, 3 on desktop -->
<div class="grid grid-cols-1 md:grid-cols-3 gap-8">
    <div>Campaign 1</div>
    <div>Campaign 2</div>
    <div>Campaign 3</div>
</div>

<!-- Flexible spacing -->
<div class="p-4 md:p-8 lg:p-12">Content</div>

<!-- Responsive text -->
<h1 class="text-2xl md:text-3xl lg:text-4xl">Title</h1>
```

---

## Performance Optimization

### 1. Image Optimization
```php
// Use responsive images
<img src="{{ $campaign->featured_image }}" 
     srcset="{{ $campaign->featured_image_thumb }} 768w,
             {{ $campaign->featured_image }} 1200w"
     sizes="(max-width: 768px) 100vw, 1200px"
     alt="{{ $campaign->title }}"
     class="w-full h-auto">

// Or use picture element
<picture>
    <source media="(max-width: 768px)" srcset="{{ $image_mobile }}">
    <img src="{{ $image_desktop }}" alt="Campaign">
</picture>
```

### 2. Lazy Loading
```php
<img src="{{ $campaign->featured_image }}" 
     loading="lazy"
     alt="{{ $campaign->title }}">
```

### 3. CSS Optimization
```bash
# Build minified CSS
npm run build

# View size
ls -lh public/css/app.css
```

### 4. Caching
```php
// Cache campaign page
Route::get('/campaigns/{slug}', function($slug) {
    return cache()->remember("campaign_{$slug}", 3600, function() use ($slug) {
        return view('campaign-detail', [
            'campaign' => Campaign::where('slug', $slug)->firstOrFail()
        ]);
    });
});
```

---

## Accessibility

### 1. Semantic HTML
```html
<!-- Good -->
<nav role="navigation">
    <a href="/">Home</a>
</nav>

<main>
    <article>
        <h1>Campaign Title</h1>
        <p>Description</p>
    </article>
</main>

<footer>
    <p>&copy; 2024 CharityHub</p>
</footer>

<!-- Not good -->
<div class="nav">...</div>
<div class="main">...</div>
```

### 2. ARIA Labels
```html
<!-- Button without text -->
<button aria-label="Close menu">✕</button>

<!-- Form labels -->
<label for="amount">Donation Amount</label>
<input id="amount" type="number">

<!-- Live regions -->
<div aria-live="polite" aria-label="Cart updates">
    Item added to cart
</div>
```

### 3. Color Contrast
```
- Normal text: 4.5:1 ratio minimum
- Large text: 3:1 ratio minimum
- UI components: 3:1 ratio minimum
```

---

## Testing Frontend

### 1. Manual Testing
```bash
# Check all pages load
- Home page
- Campaign listing
- Campaign detail (with map)
- Donation form
- Volunteer registration
- Impact reports

# Check responsiveness
- Desktop (1920px)
- Tablet (768px)
- Mobile (375px)

# Check functionality
- Click buttons
- Submit forms
- Map interactions
- Calendar selections
```

### 2. Browser Testing
```
- Chrome (latest)
- Firefox (latest)
- Safari (latest)
- Edge (latest)
- Mobile browsers (iOS Safari, Chrome Android)
```

### 3. Accessibility Testing
```bash
# Use tools
- WAVE (WebAIM)
- Axe DevTools
- Lighthouse
- Screen reader (NVDA, JAWS)
```

### 4. Performance Testing
```bash
# Check performance
- Lighthouse
- WebPageTest
- GTmetrix

# Target metrics
- Largest Contentful Paint (LCP): < 2.5s
- First Input Delay (FID): < 100ms
- Cumulative Layout Shift (CLS): < 0.1
```

---

## SEO Optimization

### 1. Meta Tags
```html
<!-- In layout.blade.php -->
<meta name="description" content="Campaign description">
<meta name="keywords" content="charity, donation, nonprofit">
<meta name="og:title" content="{{ $campaign->title }}">
<meta name="og:description" content="{{ $campaign->description }}">
<meta name="og:image" content="{{ $campaign->featured_image }}">
<meta name="og:type" content="website">
```

### 2. Structured Data
```html
<!-- JSON-LD for campaigns -->
<script type="application/ld+json">
{
    "@context": "https://schema.org",
    "@type": "Event",
    "name": "{{ $campaign->title }}",
    "description": "{{ $campaign->description }}",
    "image": "{{ $campaign->featured_image }}",
    "url": "{{ route('campaigns.show', $campaign->slug) }}"
}
</script>
```

### 3. Sitemap
```xml
<!-- public/sitemap.xml -->
<?xml version="1.0" encoding="UTF-8"?>
<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9">
    <url>
        <loc>https://charityhub.com</loc>
        <priority>1.0</priority>
    </url>
    <url>
        <loc>https://charityhub.com/campaigns</loc>
        <priority>0.8</priority>
    </url>
</urlset>
```

---

## Troubleshooting

### Maps Not Displaying
1. Check Google Maps API key in `.env`
2. Verify API is enabled in Google Cloud Console
3. Check browser console for errors
4. Verify latitude/longitude values in database

### Stripe Payment Failing
1. Check Stripe API key in `.env`
2. Verify element is mounted to DOM
3. Check browser console for errors
4. Verify test card is valid

### Livewire Component Not Updating
1. Verify component is in `app/Livewire/` directory
2. Check component namespace
3. Run `php artisan livewire:discover`
4. Clear Laravel cache

### Images Not Showing
1. Run `php artisan storage:link`
2. Check file permissions on storage folder
3. Verify image paths in database
4. Check storage configuration

---

## Best Practices

✅ **Use Blade components** for reusable UI
✅ **Cache static pages** where possible
✅ **Lazy load images** for performance
✅ **Minify CSS/JS** before production
✅ **Test on real devices** not just browsers
✅ **Optimize images** before uploading
✅ **Use semantic HTML** for accessibility
✅ **Validate forms** on client and server
✅ **Track performance** with tools
✅ **Monitor errors** with Sentry

---

## Resources

- Tailwind CSS: https://tailwindcss.com
- Alpine.js: https://alpinejs.dev
- Livewire: https://livewire.laravel.com
- Stripe.js: https://stripe.com/docs/stripe-js
- Google Maps API: https://developers.google.com/maps

---

**Frontend Ready for Production** ✅
