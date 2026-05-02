# CharityHub - Complete System Guide

## Overview

CharityHub is a production-ready nonprofit donation and campaign management platform built with Laravel 11, featuring:

- **Backend API** - RESTful endpoints for all operations
- **Payment Integration** - Stripe & PayMob support
- **Real-Time Features** - Livewire components for live updates
- **Queue System** - Async processing for certificates, emails, reports
- **Public Frontend** - Responsive Blade templates
- **Maps Integration** - Google Maps for location-based campaigns
- **Volunteer System** - Scheduling with conflict detection
- **Impact Tracking** - Reports with photo galleries
- **Email System** - Confirmations and certificates
- **Complete Testing** - Payment flows and edge cases

---

## Quick Start

```bash
# Install
composer install && npm install

# Setup
php artisan key:generate
php artisan migrate

# Configure
# Edit .env with payment provider credentials and Google Maps API key

# Run
php artisan serve          # Terminal 1
npm run dev               # Terminal 2
php artisan queue:work    # Terminal 3
```

---

## Architecture Layers

### 1. API Layer
**File:** `app/Http/Controllers/`

- AuthController - Authentication
- DonationController - Donations
- CampaignController - Campaigns
- SubscriptionController - Recurring donations
- VolunteerController - Volunteering
- StripeWebhookController - Stripe events
- PayMobWebhookController - PayMob events
- PublicCampaignController - Public pages
- PublicImpactReportController - Impact reports
- PublicVolunteerController - Volunteer pages

### 2. Service Layer
**File:** `app/`

- DonationService - Payment orchestration
- StripePaymentDriver - Stripe implementation
- PayMobPaymentDriver - PayMob implementation
- PaymentServiceInterface - Payment contract

### 3. Queue System
**File:** `app/`

- GenerateCertificatePDF - PDF generation
- SendDonationConfirmationEmail - Email sending
- UpdateCampaignLedger - Ledger updates
- ExportCampaignReport - CSV export
- SendBulkEmails - Batch emails

### 4. Real-Time Components
**File:** `app/`

- LiveCampaignProgress - Live stats
- LiveDonationFeed - Live donations
- VolunteerScheduleForm - Scheduling

### 5. Models
**File:** `app/Models/`

- User, Campaign, Donation, Subscription
- Volunteer, VolunteerSchedule
- Certificate, ImpactReport, ImpactGallery
- AuditLog

### 6. Frontend Views
**File:** `resources/views/`

- layout.blade.php - Main template
- navigation.blade.php - Navbar
- footer.blade.php - Footer
- home.blade.php - Homepage
- campaigns-index.blade.php - Campaign list
- campaign-detail.blade.php - Campaign page
- donation-form.blade.php - Donation page
- volunteer-register.blade.php - Volunteer form
- impact-report-detail.blade.php - Report page

---

## Database Schema

### Core Tables
- `users` - User accounts
- `campaigns` - Fundraising campaigns
- `donations` - Donation records
- `subscriptions` - Recurring donations
- `volunteers` - Volunteer registrations
- `volunteer_schedules` - Work schedules
- `certificates` - Generated certificates
- `impact_reports` - Campaign reports
- `impact_galleries` - Report photos
- `audit_logs` - Transaction history

### Key Relationships
```
users 1 → many donations
users 1 → many subscriptions
campaigns 1 → many donations
campaigns 1 → many volunteers
campaigns 1 → many impact_reports
impact_reports 1 → many impact_galleries
```

---

## Payment Flow

```
1. User submits donation form
   ↓
2. DonationService selected payment driver
   ↓
3. Stripe/PayMob processes payment
   ↓
4. Webhook received + verified
   ↓
5. Donation marked completed
   ↓
6. DonationReceived event fires
   ↓
7. 3 jobs queued:
   - GenerateCertificatePDF
   - SendDonationConfirmationEmail
   - UpdateCampaignLedger
   ↓
8. Audit log created
```

---

## Configuration

### Payment Provider

**Stripe:**
```bash
PAYMENT_DRIVER=stripe
STRIPE_PUBLIC_KEY=pk_test_...
STRIPE_SECRET_KEY=sk_test_...
STRIPE_WEBHOOK_SECRET=whsec_...
```

**PayMob:**
```bash
PAYMENT_DRIVER=paymob
PAYMOB_API_KEY=...
PAYMOB_INTEGRATION_ID=...
PAYMOB_HMAC_SECRET=...
```

### Google Maps

```bash
GOOGLE_MAPS_API_KEY=AIza...
```

### Queue

```bash
QUEUE_CONNECTION=database  # Already configured
```

### Mail

```bash
MAIL_MAILER=log            # Development
MAIL_MAILER=smtp           # Production
```

---

## Routes

### Public Routes (Web)
```
GET  /                           Home page
GET  /campaigns                  Campaign listing
GET  /campaigns/{slug}           Campaign detail
GET  /campaigns/{slug}/donate    Donation form
GET  /campaigns/{slug}/impact-reports          Reports list
GET  /campaigns/{slug}/impact-reports/{id}     Report detail
GET  /campaigns/{slug}/volunteer               Volunteer form
GET  /campaigns/{slug}/volunteer/schedule      Schedule page
```

### API Routes (REST)
```
POST   /api/auth/register
POST   /api/auth/login
POST   /api/auth/logout

GET    /api/campaigns
POST   /api/campaigns
GET    /api/campaigns/{id}
PUT    /api/campaigns/{id}

POST   /api/donations
GET    /api/donations
GET    /api/donations/{id}
POST   /api/donations/{id}/refund
GET    /api/my-donations

POST   /api/subscriptions
GET    /api/subscriptions
POST   /api/subscriptions/{id}/pause
POST   /api/subscriptions/{id}/cancel

POST   /api/webhooks/stripe
POST   /api/webhooks/paymob

GET    /api/my-certificates
GET    /api/certificates/{id}
POST   /api/certificates/{id}/download
```

---

## Security Features

✅ **Idempotency Keys** - Prevent duplicate charges
✅ **Webhook Signature Verification** - HMAC-SHA256
✅ **Audit Logging** - All transactions logged
✅ **Authorization Policies** - Role-based access
✅ **Input Validation** - All endpoints validated
✅ **HTTPS Required** - Payment provider requirement
✅ **Rate Limiting** - Protect API endpoints
✅ **CSRF Protection** - All forms protected

---

## Testing

```bash
# Run all tests
php artisan test

# Payment tests
php artisan test --filter=PaymentSimulationTest

# Frontend tests
php artisan test --filter=PublicPagesTest

# Webhook tests
php artisan test --filter=StripeWebhookTest
```

### Test Coverage
- ✅ Payment flows (success, failure, refund)
- ✅ Idempotency
- ✅ Subscriptions
- ✅ Public pages
- ✅ SEO URLs
- ✅ Volunteer scheduling
- ✅ Impact reports
- ✅ Social sharing

---

## Deployment

### Pre-Deployment Checklist
- [ ] Environment variables configured
- [ ] Database migrations run
- [ ] Queue worker configured
- [ ] Payment provider credentials set
- [ ] Google Maps API key added
- [ ] Webhook URLs registered
- [ ] SSL certificate installed
- [ ] Email provider configured
- [ ] Supervisor configured for workers
- [ ] Database backups scheduled

### Production Environment

```bash
APP_ENV=production
APP_DEBUG=false
MAIL_MAILER=smtp
PAYMENT_DRIVER=stripe
QUEUE_CONNECTION=database
```

### Start Queue Workers

```bash
[program:charityhub-worker]
process_name=%(program_name)s_%(process_num)02d
command=php /var/www/charityhub/artisan queue:work
autostart=true
autorestart=true
numprocs=4
```

---

## Monitoring

### Queue Status
```bash
php artisan queue:work
php artisan queue:failed
php artisan queue:retry all
```

### Audit Logs
```sql
SELECT * FROM audit_logs WHERE action LIKE 'DONATION%' ORDER BY created_at DESC;
```

### Failed Jobs
```sql
SELECT * FROM failed_jobs LIMIT 20;
```

### Email Logs
```bash
tail -f storage/logs/laravel.log
```

---

## Troubleshooting

### Queue Jobs Not Processing
- Check worker is running: `php artisan queue:work`
- View failed jobs: `php artisan queue:failed`
- Check logs: `tail -f storage/logs/laravel.log`

### Webhooks Not Received
- Verify URL in provider dashboard
- Check HTTPS certificate
- Verify webhook secret matches
- Check firewall allows incoming

### Maps Not Displaying
- Verify Google Maps API key
- Check API is enabled in Google Cloud
- Confirm key has Maps API enabled
- Check browser console for errors

### Emails Not Sending
- Development: Check storage/logs/laravel.log
- Production: Verify SMTP credentials
- Check queue worker running
- Review email logs

---

## Performance Tips

1. **Cache Queries**
   ```php
   Cache::remember('campaign_'.$id, 3600, function() {
       return Campaign::find($id);
   });
   ```

2. **Use Queues**
   - Long-running tasks → Queue job
   - Certificate generation → Queue
   - Bulk emails → Queue

3. **Database Optimization**
   - Add indexes (already done)
   - Monitor slow queries
   - Use eager loading

4. **Frontend Optimization**
   - Lazy load images
   - Minify CSS/JS
   - Use CDN for assets

---

## Documentation Files

| File | Purpose |
|------|---------|
| QUICK_REFERENCE.md | Cheat sheet |
| COMPLETE_SETUP.md | Setup guide |
| ARCHITECTURE.md | System design |
| PAYMENT_INTEGRATION.md | Payment setup |
| QUEUE_JOBS.md | Background jobs |
| LIVEWIRE_REALTIME.md | Real-time features |
| API_COMPLETE_GUIDE.md | API docs |
| DEPLOYMENT_CHECKLIST.md | Production deploy |
| PHASE2_COMPLETION_SUMMARY.md | Phase 2 summary |
| PHASE3_COMPLETION.md | Phase 3 summary |

---

## Support

For issues, check:
1. Logs: `storage/logs/laravel.log`
2. Database: Audit logs table
3. Queue: Failed jobs table
4. Documentation: README files

---

## Next Steps

1. **Deploy to Production**
   - Follow DEPLOYMENT_CHECKLIST.md
   - Configure payment providers
   - Set up monitoring

2. **Test Payment Flow**
   - Create test campaign
   - Make test donation
   - Verify webhook receipt
   - Check certificate generation

3. **Monitor System**
   - Watch queue depth
   - Review error logs
   - Track payment success rate

4. **Expand Features**
   - Add more payment providers
   - Implement admin dashboard
   - Build mobile app
   - Add blockchain for certificates

---

## Version Info

**CharityHub v1.0**
- Phase 1: Backend foundation ✅
- Phase 2: Payment & Real-time ✅
- Phase 3: Frontend & Polish ✅

**Status: Production Ready 🚀**
