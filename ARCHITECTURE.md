# Complete Architecture & Integration Guide

## System Overview

CharityHub is a production-grade Laravel 11 platform for nonprofit donation management with:
- Multi-role authentication (Admin, Donor, Volunteer)
- Multiple payment providers (Stripe, PayMob)
- Async processing with queue system
- Real-time updates with Livewire
- Comprehensive audit logging
- PDF certificate generation
- Volunteer scheduling

## Architecture Layers

### 1. API Layer (`app/Http/Controllers`)
REST endpoints handling HTTP requests and responses.
- AuthController - User authentication
- DonationController - Donation CRUD + refunds
- CampaignController - Campaign management
- SubscriptionController - Recurring donations
- VolunteerController - Volunteer scheduling
- StripeWebhookController - Stripe events
- PayMobWebhookController - PayMob events

### 2. Service Layer (`app/DonationService`)
Business logic orchestration.
- DonationService - Coordinates donation processing with selected payment driver
- PaymentServiceInterface - Contract for payment providers
- StripePaymentDriver - Stripe implementation
- PayMobPaymentDriver - PayMob implementation

### 3. Model Layer (`app/Models`)
Data models with relationships:
- User, Campaign, Donation, Subscription
- Volunteer, VolunteerSchedule
- ImpactReport, Certificate
- AuditLog

### 4. Event System (`app/Events`, `app/Listeners`)
Event-driven architecture:
- DonationReceived event → fires 3 listeners
  - GenerateCertificatePDF (queued job)
  - SendDonationConfirmationEmail (queued job)
  - UpdateCampaignLedger (queued job)

### 5. Queue System (`app/Jobs`)
Async background processing:
- GenerateCertificatePDF - PDF generation with QR codes
- SendDonationConfirmationEmail - Email with certificate link
- UpdateCampaignLedger - Atomic ledger updates
- ExportCampaignReport - CSV export
- SendBulkEmails - Batch email sending

### 6. Real-Time Layer (`app/LiveCampaignProgress`, `app/LiveDonationFeed`)
Livewire components for live updates:
- Campaign progress bar
- Recent donations feed
- Real-time stats

### 7. Authorization Layer (`app/Policies`)
Role-based access control:
- CampaignPolicy - Campaign ownership/admin
- DonationPolicy - Own donations only
- VolunteerPolicy - Schedule management
- CertificatePolicy - Certificate access
- ImpactReportPolicy - Report authorization

## Data Flow: Complete Donation Lifecycle

```
1. USER INITIATES DONATION
   POST /api/donations
   │
   ├─ Validate request (amount, campaign exists, user)
   ├─ Check idempotency key (prevent duplicates)
   ├─ Return 201 if duplicate found
   └─ Continue if new donation

2. PAYMENT PROCESSING
   DonationService::processDonation()
   │
   ├─ Create Donation record (status: pending)
   ├─ Select payment driver (Stripe or PayMob)
   ├─ Call driver->processPayment()
   │  │
   │  ├─ [Stripe] Create PaymentIntent
   │  │  ├─ Set amount, currency, metadata (donation_id, idempotency_key)
   │  │  └─ Return payment intent or error
   │  │
   │  └─ [PayMob] Call payment API
   │     ├─ Create order
   │     ├─ Generate payment link
   │     └─ Return transaction details
   │
   └─ Update Donation (status, transaction_id)

3. PAYMENT WEBHOOK RECEIVED
   POST /api/webhooks/stripe or /api/webhooks/paymob
   │
   ├─ Verify webhook signature (HMAC-SHA256)
   ├─ Check for duplicate (via transaction_id)
   ├─ Extract payment event data
   ├─ Find corresponding Donation
   ├─ Update Donation status
   └─ Continue if success...

4. EVENT DISPATCH & ASYNC JOBS
   DonationReceived event dispatched
   │
   ├─ Queue Job 1: GenerateCertificatePDF
   │  ├─ Fetch Donation + User + Campaign
   │  ├─ Generate QR code (certificate_id)
   │  ├─ Render Blade template with data
   │  ├─ Convert to PDF using DomPDF
   │  └─ Store in storage/app/certificates/{id}.pdf
   │
   ├─ Queue Job 2: SendDonationConfirmationEmail
   │  ├─ Fetch Donation + Certificate
   │  ├─ Render email Blade template
   │  ├─ Attach certificate link
   │  └─ Send via configured mailer
   │
   └─ Queue Job 3: UpdateCampaignLedger
      ├─ Atomic increment campaign.current_amount
      ├─ Recalculate progress percentage
      └─ Trigger real-time UI refresh

5. AUDIT LOGGING
   AuditLog::log('DONATION_INITIATED', ...)
   │
   ├─ Store user_id, action, model, model_id
   ├─ Store IP address, user agent
   ├─ Store changes (before/after values)
   └─ Store description (human readable)

6. REAL-TIME UPDATES
   Livewire components refresh
   │
   ├─ LiveCampaignProgress updates progress bar
   └─ LiveDonationFeed shows new donation in feed
```

## Payment Driver Interface

All drivers implement PaymentServiceInterface:

```php
interface PaymentServiceInterface {
    public function processPayment(array $data): array;
    public function refund(string $transactionId, float $amount): array;
    public function verifyTransaction(string $transactionId): array;
    public function createSubscription(array $data): array;
    public function cancelSubscription(string $subscriptionId): array;
}
```

### Stripe Driver
- Uses Stripe PHP SDK
- Manages PaymentIntents for one-time donations
- Manages Subscriptions for recurring donations
- Webhook events: payment_intent.*, customer.subscription.*

### PayMob Driver
- REST API integration
- Mock implementation for development
- Webhook events: transaction_processed, subscription_*

## Security Implementation

### 1. Idempotency
- Unique constraint on (user_id, campaign_id, amount, idempotency_key)
- Prevents duplicate charges on network retries
- Checked in DonationService before payment processing

### 2. Webhook Signature Verification
- Stripe: HMAC-SHA256 on Stripe-Signature header
- PayMob: HMAC on X-HMAC-SHA256 header
- Both verify timestamp + signature to prevent replay attacks

### 3. Authentication
- Sanctum API tokens for protected routes
- Role-based access control via Policies
- Audit logging for all financial transactions

### 4. Validation
- Request-level validation (FormRequest classes)
- Model-level validation (custom rules)
- Fillable/guarded to prevent mass assignment

### 5. Financial Safety
- Audit logs all transactions
- Refunds create new log entries
- Transaction IDs unique in database
- Amount validation (> 0, reasonable max)

## Error Handling

### Payment Failures
1. Payment provider returns error
2. Donation marked as 'failed'
3. User notified of payment method issues
4. No job queued, no email sent

### Webhook Failures
1. Duplicate transaction check prevents re-processing
2. Failed job retry via queue (3 attempts default)
3. Failed jobs logged in failed_jobs table
4. Admin can retry manually: `php artisan queue:retry {id}`

### Network Retries
1. Client sends idempotency_key with each request
2. Server checks for existing donation with same key
3. Returns existing donation if found
4. Prevents accidental duplicate charges

## Configuration Priority

1. Environment variables (.env)
2. config/services.php
3. Hardcoded defaults (fallback)

Payment driver selection:
```php
$driver = config('services.payment_driver', 'paymob');
// Checks .env PAYMENT_DRIVER, falls back to 'paymob'
```

## Database Schema Relationships

```
users (1)
├─ (many) donations
├─ (many) subscriptions
├─ (many) volunteer_schedules
└─ (many) audit_logs

campaigns (1)
├─ (many) donations
└─ (many) volunteers

donations (1)
├─ (1) user
├─ (1) campaign
└─ (1) certificate

subscriptions (1)
├─ (1) user
└─ (1) campaign

volunteer_schedules (1)
├─ (1) volunteer
└─ (1) campaign

certificates (1)
├─ (1) donation
└─ (1) user

impact_reports (1)
└─ (1) campaign

audit_logs (1)
└─ (1) user [soft deleted allowed]
```

## Deployment Checklist

- [ ] Environment variables configured (STRIPE_*, PAYMOB_*)
- [ ] Database migrations run (`php artisan migrate`)
- [ ] Queue worker running (`php artisan queue:work`)
- [ ] Supervisor configured for production workers
- [ ] Storage directory writable (chmod 755)
- [ ] Webhook URLs registered in payment providers
- [ ] HTTPS enabled (required for payment providers)
- [ ] Rate limiting configured on API endpoints
- [ ] Logs rotated and monitored
- [ ] Database backups scheduled
- [ ] Audit logs retained per compliance
- [ ] Certificate generation tested
- [ ] Email sending tested

## Performance Metrics

- Donation creation: < 500ms (sync response)
- Certificate generation: 1-2s (async job)
- Email sending: < 5s (async job)
- Campaign progress update: < 100ms (atomic)
- Livewire component render: < 1s

## Testing Coverage

- Unit tests for payment drivers
- Feature tests for donation flow
- Webhook tests for both providers
- Idempotency tests
- Authorization policy tests
- Queue job tests
- Email sending tests
- Certificate generation tests
