# CharityHub - Nonprofit Donation & Campaign Management Platform

## Backend Foundation Setup

### Quick Setup

```bash
cd charityhub

# Install dependencies
composer install
npm install

# Generate app key
php artisan key:generate

# Create database and run migrations
php artisan migrate

# Seed sample data
php artisan db:seed

# Start development server
composer run dev
```

## Architecture

### Directory Structure
```
app/
├── Models/              # Eloquent models
├── Http/
│   └── Controllers/     # API controllers
├── Providers/           # Service providers
├── DonationService.php  # Business logic
├── PaymentService.php   # Payment processor
├── Events/              # Events (DonationReceived)
├── Listeners/           # Event handlers
└── Policies/            # Authorization policies
```

### Database Schema

#### Users
- id, name, email, password, role (admin|donor|volunteer)
- bio, phone, avatar_url, is_active
- Timestamps

#### Campaigns
- id, user_id, title, description, detailed_content
- goal_amount, current_amount, deadline, status
- category, image_url, beneficiary_count
- Soft deletes, timestamps

#### Donations
- id, user_id, campaign_id, amount, payment_method
- status (pending|completed|failed|refunded), transaction_id
- idempotency_key (for deduplication)
- currency, metadata, notes
- Timestamps

#### Subscriptions
- id, user_id, campaign_id, amount, frequency (weekly|monthly|yearly)
- status (active|paused|cancelled), next_charge_at
- Timestamps

#### Volunteers
- id, user_id, campaign_id, skills, total_hours
- status (active|inactive|completed), joined_at
- Timestamps

#### VolunteerSchedules
- id, volunteer_id, campaign_id, date, hours
- status (scheduled|completed|cancelled), description
- Timestamps

#### ImpactReports
- id, campaign_id, user_id, title, content
- metrics (JSON), image_url, status (draft|published)
- views count
- Timestamps

#### Certificates
- id, user_id, campaign_id, certificate_number
- type (donation|volunteer), amount_or_hours
- file_path, downloaded flag
- Timestamps

#### AuditLogs
- id, user_id, action, model, model_id
- changes (JSON), ip_address, user_agent, description
- Timestamps

## API Endpoints

### Authentication (via Laravel Sanctum)
```
POST /auth/login
POST /auth/register
POST /auth/logout
```

### Campaigns
```
GET    /api/campaigns              # List all
POST   /api/campaigns              # Create
GET    /api/campaigns/{id}         # Show
PUT    /api/campaigns/{id}         # Update
DELETE /api/campaigns/{id}         # Delete
```

### Donations
```
GET    /api/donations              # Admin only
GET    /api/donations/{id}         # Admin only
POST   /api/donations              # Create
POST   /api/donations/{id}/refund  # Refund
GET    /api/my-donations           # User's donations
```

### Subscriptions
```
GET    /api/subscriptions          # User's subscriptions
POST   /api/subscriptions          # Create
GET    /api/subscriptions/{id}     # Show
POST   /api/subscriptions/{id}/pause
POST   /api/subscriptions/{id}/resume
POST   /api/subscriptions/{id}/cancel
```

### Volunteering
```
POST   /api/campaigns/{id}/volunteer          # Register
POST   /api/campaigns/{id}/schedule-work      # Schedule
POST   /api/volunteer-schedules/{id}/complete # Mark complete
GET    /api/my-volunteering                   # User's volunteering
GET    /api/campaigns/{id}/volunteers         # Campaign volunteers
```

### Impact Reports
```
POST   /api/campaigns/{id}/impact-reports     # Create
GET    /api/impact-reports/{id}               # View
PUT    /api/impact-reports/{id}               # Update
GET    /api/campaigns/{id}/impact-reports     # List (published)
```

### Certificates
```
GET    /api/my-certificates                   # User's certificates
GET    /api/certificates/{id}                 # View
POST   /api/certificates/{id}/download        # Mark downloaded
```

## Services & Events

### DonationService
Handles donation processing with idempotency and payment integration.

**Methods:**
- `processDonation(array $data)` - Process new donation
- `refundDonation(Donation $donation)` - Process refund

### PaymentService
Interfaces with payment providers (pluggable).

**Methods:**
- `processPayment(array $data)` - Process payment
- `refund(string $transactionId, float $amount)` - Refund payment
- `verifyTransaction(string $transactionId)` - Verify transaction

### Events & Listeners
**DonationReceived** event triggers:
1. **GenerateCertificate** - Creates certificate
2. **SendDonationEmail** - Sends confirmation email
3. **UpdateLedger** - Updates campaign fundraising total

## Authorization (Policies)

- **CampaignPolicy** - Only owner or admin can modify
- **DonationPolicy** - Users can refund own donations
- **SubscriptionPolicy** - Users can manage own subscriptions
- **CertificatePolicy** - Users can view own certificates
- **ImpactReportPolicy** - Published reports visible to all

## Key Features Implemented

✅ **RBAC** - Admin, Donor, Volunteer roles
✅ **Idempotency** - Donation deduplication via idempotency key
✅ **Audit Logging** - Track all financial transactions
✅ **Event-Driven** - Donations trigger automated workflows
✅ **Repository Pattern** - Service layer abstraction
✅ **Mass Assignment Protection** - Model fillables configured
✅ **Authorization** - Gate/Policy-based access control
✅ **Database Transactions** - Safe donation processing
✅ **Soft Deletes** - Campaign archival support

## Next Steps

1. **Install Filament Admin Panel**
   ```bash
   php artisan filament:install
   php artisan filament:make:resource CampaignResource
   ```

2. **Set up Authentication**
   ```bash
   composer require laravel/breeze --dev
   php artisan breeze:install
   ```

3. **Configure Mail** - Update .env for production mail service
4. **Payment Gateway** - Implement real PaymentService provider
5. **Deploy to Production** - Configure proper database & caching

## Notes

- All timestamps in UTC
- Financial amounts stored as DECIMAL(15,2)
- Events queued via database driver
- Mail logged to storage/logs for development
