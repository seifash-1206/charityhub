# CharityHub Backend - Technical Documentation

## Architecture Overview

### Clean Architecture Layers

```
┌─────────────────────────────────────────────────────────────┐
│                    API Layer (Controllers)                   │
├─────────────────────────────────────────────────────────────┤
│          Service Layer (DonationService, etc.)               │
├─────────────────────────────────────────────────────────────┤
│      Domain Models (Eloquent Models with Business Logic)     │
├─────────────────────────────────────────────────────────────┤
│            Database Layer (Migrations, Repositories)         │
└─────────────────────────────────────────────────────────────┘
```

### Design Patterns

1. **Repository Pattern** - Service layer abstracts data access
2. **Dependency Injection** - Services and interfaces bound in IoC
3. **Event-Driven Architecture** - Decoupled business logic via events
4. **Policy-Based Authorization** - Gate and policy patterns for RBAC
5. **Service Layer** - Business logic encapsulation

## Core Services

### PaymentServiceInterface
**Location:** `app/PaymentServiceInterface.php`
**Implementation:** `app/PaymentService.php`

Handles payment processing with pluggable implementation.

```php
interface PaymentServiceInterface {
    public function processPayment(array $data): array;
    public function refund(string $transactionId, float $amount): array;
    public function verifyTransaction(string $transactionId): bool;
}
```

### DonationService
**Location:** `app/DonationService.php`

Orchestrates donation processing with idempotency.

**Key Features:**
- Idempotency via `idempotency_key` unique constraint
- Duplicate detection for same transactions
- Payment processing delegation
- Event dispatch on completion
- Refund coordination

```php
public function processDonation(array $data): Donation
public function refundDonation(Donation $donation): bool
```

## Event System

### DonationReceived Event
Fired when donation is successfully processed.

**Subscribers:**
1. `GenerateCertificate` - Creates donation certificate
2. `SendDonationEmail` - Emails confirmation
3. `UpdateLedger` - Updates campaign total

All listeners implement `ShouldQueue` for async processing.

## Database Schema

### Foreign Keys & Relationships

```
users ─── campaigns (1:many)
       ├── donations (1:many)
       ├── subscriptions (1:many)
       ├── volunteers (1:many)
       ├── certificates (1:many)
       └── audit_logs (1:many)

campaigns ─── donations (1:many)
           ├── subscriptions (1:many)
           ├── volunteers (1:many)
           ├── volunteer_schedules (1:many)
           ├── impact_reports (1:many)
           └── certificates (nullable:many)

volunteers ─── volunteer_schedules (1:many)
```

### Indexes
- `donations.idempotency_key` (UNIQUE)
- `donations.transaction_id` (UNIQUE)
- `donations.user_id, campaign_id` (composite for fast lookup)
- `subscriptions.user_id, campaign_id` (composite)
- `audit_logs.user_id, created_at` (for audits)

### Soft Deletes
Campaigns use soft deletes for archival without data loss.

## Models & Relationships

### User Model
```php
// Role-checking methods
$user->isAdmin()      // role === 'admin'
$user->isDonor()      // role === 'donor'
$user->isVolunteer()  // role === 'volunteer'

// Relationships
$user->campaigns()
$user->donations()
$user->subscriptions()
$user->volunteers()
$user->certificates()
```

### Campaign Model
```php
// Helper methods
$campaign->getProgressPercentage()  // (current/goal) * 100
$campaign->isActive()               // status=active AND deadline>now

// Relationships
$campaign->donations()
$campaign->volunteers()
$campaign->subscriptions()
```

### Donation Model
```php
// Status methods
$donation->isCompleted()
$donation->markCompleted()
$donation->markFailed()
$donation->markRefunded()

// Timestamps
$donation->created_at    // When donation was recorded
$donation->updated_at    // Last status change
```

## Authorization & Policies

### CampaignPolicy
- `create()` - Donors and admins only
- `update()` - Owner or admin
- `delete()` - Owner or admin
- `viewAny()` - Everyone
- `view()` - Everyone
- `restore()`/`forceDelete()` - Admin only

### DonationPolicy
- `create()` - Everyone
- `refund()` - Donor or admin
- `viewAny()` - Admin only
- `view()` - Admin only

### SubscriptionPolicy
- `view()` - Owner or admin
- `update()` - Owner or admin
- `delete()` - Owner or admin

### CertificatePolicy
- `view()` - Owner or admin
- `viewAny()` - Everyone
- `create()` - Admin only

### ImpactReportPolicy
- `view()` - Public if published, admin always
- `create()` - Admin or donor
- `update()` - Author or admin
- `delete()` - Author or admin

## API Response Format

All API responses use JSON:

```json
{
  "data": {},
  "message": "Success"
}
```

Paginated responses:
```json
{
  "data": [],
  "links": {
    "first": "...",
    "last": "...",
    "prev": null,
    "next": "..."
  },
  "meta": {
    "current_page": 1,
    "from": 1,
    "last_page": 1,
    "path": "...",
    "per_page": 15,
    "to": 5,
    "total": 5
  }
}
```

## Authentication

### Token-Based (Sanctum)
```
Authorization: Bearer {token}
```

Tokens are personal access tokens created on login.

### Session-Based (Future)
For web frontend, use session guard.

## Queue Processing

### Database Queue Driver
Jobs stored in `jobs` table, processed by `php artisan queue:listen`.

**Queued Listeners:**
- `GenerateCertificate` - May take 2-5 seconds
- `SendDonationEmail` - May take 1-3 seconds
- `UpdateLedger` - Instant, queued for consistency

### Running Queues
```bash
# Development with auto-restart
php artisan queue:listen --tries=1 --timeout=0

# Production
php artisan queue:work --daemon
```

## Audit Logging

AuditLog model tracks all financial transactions:

```php
AuditLog::log(
    action: 'CREATE',
    model: 'Donation',
    modelId: 123,
    changes: ['amount' => 100],
    description: 'Donation processed'
);
```

**Logged Actions:**
- POST requests (create)
- PUT requests (update)
- DELETE requests (delete)
- Refunds
- Payment failures

## Security Considerations

### Mass Assignment Protection
All models use `#[Fillable]` attributes to whitelist mass-assignable fields.

### Idempotency
Donations use unique `idempotency_key` to prevent duplicate processing.

### Rate Limiting (Recommended)
Implement throttle middleware on auth/donation endpoints.

### CORS (Recommended)
Configure CORS middleware for frontend domain.

### Input Validation
All requests validated via FormRequest or inline validation.

### SQL Injection Prevention
Eloquent parameter binding prevents SQL injection.

### Timestamps & Audit Trail
All transactions logged with user, IP, and user-agent.

## Caching Strategy

Recommended caches (not implemented):
- Campaign totals (invalidate on donation)
- User donation history (TTL: 1 hour)
- Impact reports (TTL: 24 hours)

## Error Handling

Standard HTTP status codes:
- `201 Created` - Successful creation
- `200 OK` - Successful read/update
- `204 No Content` - Deletion/logout
- `400 Bad Request` - Validation error
- `401 Unauthorized` - Missing/invalid auth
- `403 Forbidden` - Authorization failure
- `404 Not Found` - Resource not found
- `422 Unprocessable Entity` - Validation failure
- `500 Server Error` - Server error

## File Structure

```
app/
├── Models/
│   ├── User.php
│   ├── Campaign.php
│   ├── Donation.php
│   ├── Subscription.php
│   ├── Volunteer.php
│   ├── VolunteerSchedule.php
│   ├── ImpactReport.php
│   ├── Certificate.php
│   └── AuditLog.php
├── Http/Controllers/
│   ├── AuthController.php
│   ├── CampaignController.php
│   ├── DonationController.php
│   ├── SubscriptionController.php
│   ├── VolunteerController.php
│   ├── ImpactReportController.php
│   └── CertificateController.php
├── Providers/
│   ├── AppServiceProvider.php
│   └── EventServiceProvider.php
├── DonationService.php
├── PaymentService.php
├── PaymentServiceInterface.php
├── DonationReceived.php
├── GenerateCertificate.php
├── SendDonationEmail.php
├── UpdateLedger.php
├── *Policy.php (Authorization)
├── LogTransactionMiddleware.php
└── StoreDonationRequest.php

database/
├── migrations/
│   ├── create_users_table.php
│   ├── create_campaigns_table.php
│   ├── create_donations_table.php
│   ├── create_subscriptions_table.php
│   ├── create_volunteers_table.php
│   ├── create_volunteer_schedules_table.php
│   ├── create_impact_reports_table.php
│   ├── create_certificates_table.php
│   └── create_audit_logs_table.php
├── factories/
│   ├── UserFactory.php
│   └── CampaignFactory.php
└── seeders/
    └── DatabaseSeeder.php

routes/
├── api.php (protected API)
└── web.php (web routes)

config/
├── app.php
├── auth.php (with Sanctum)
├── database.php (MySQL)
├── queue.php (database driver)
├── mail.php (log driver)
└── charityhub.php (app constants)
```

## Testing (Ready to add)

Create tests with PHPUnit:

```php
// tests/Feature/DonationTest.php
test('user can donate to campaign', function() {
    // Test implementation
});
```

## Deployment Checklist

- [ ] Environment variables configured
- [ ] Database migrations run
- [ ] Sanctum configured for CORS
- [ ] Queue worker running
- [ ] Mail service configured
- [ ] Payment provider API keys set
- [ ] Audit logs table optimized
- [ ] Soft delete queries optimized
- [ ] Database backups automated
- [ ] Error tracking (Sentry) configured
- [ ] Rate limiting middleware added
- [ ] CORS middleware configured
- [ ] API documentation (OpenAPI/Swagger) generated
