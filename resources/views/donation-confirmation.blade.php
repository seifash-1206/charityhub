@component('mail::message')
# Donation Confirmation

Hello {{ $donor_name }},

Thank you for your generous donation of **{{ $amount }} {{ $currency }}** to the campaign **{{ $campaign_name }}**.

Your donation will make a real difference in our community. We are grateful for your support.

**Donation Details:**
- **Campaign:** {{ $campaign_name }}
- **Amount:** {{ $amount }} {{ $currency }}
- **Date:** {{ $donation_date }}
- **Transaction ID:** {{ $transaction_id }}

@if($download_certificate)
@component('mail::button', ['url' => $certificate_url])
Download Certificate
@endcomponent
@endif

If you have any questions, please don't hesitate to contact us.

@component('mail::subcopy')
This is an automated email. Please do not reply to this message.
@endcomponent

@endcomponent