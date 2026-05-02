# CharityHub - Quick Reference

## Key Files

| File | Purpose |
|------|---------|
| `app/DonationService.php` | Main service for donation processing |
| `app/StripePaymentDriver.php` | Stripe payment integration |
| `app/PayMobPaymentDriver.php` | PayMob payment integration |
| `app/Http/Controllers/StripeWebhookController.php` | Stripe webhook handler |
| `app/Http/Controllers/PayMobWebhookController.php` | PayMob webhook handler |
| `app/GenerateCertificatePDF.php` | Queue job for PDF generation |
| `app/SendDonationConfirmationEmail.php` | Queue job for emails |
| `app/UpdateCampaignLedger.php` | Queue job for ledger updates |
| `app/LiveCampaignProgress.php` | Livewire component for progress |
| `app/LiveDonationFeed.php` | Livewire component for feed |
| `config/services.php` | Payment provider configuration |
| `routes/api.php` | API endpoints + webhook routes |

## Environment Setup

```bash
# Copy template
cp .env.example .env

# Generate key
php artisan key:generate

# Configure payment provider
PAYMENT_DRIVER=stripe
STRIPE_PUBLIC_KEY=pk_test_...
STRIPE_SECRET_KEY=sk_test_...
STRIPE_WEBHOOK_SECRET=whsec_...

# Run migrations
php artisan migrate

# Start workers
php artisan queue:work

# Serve
php artisan serve
npm run dev
```

## API Endpoints

```
POST   /api/auth/register              - Register user
POST   /api/auth/login                 - Login (returns token)
POST   /api/auth/logout                - Logout
GET    /api/auth/user                  - Get current user

GET    /api/campaigns                  - List campaigns
POST   /api/campaigns                  - Create campaign (admin)
GET    /api/campaigns/{id}             - Get campaign detail
PUT    /api/campaigns/{id}             - Update campaign
DELETE /api/campaigns/{id}             - Delete campaign

GET    /api/donations                  - List donations
POST   /api/donations                  - Create donation
GET    /api/donations/{id}             - Get donation
GET    /api/my-donations               - My donations
POST   /api/donations/{id}/refund      - Refund donation

POST   /api/subscriptions              - Create subscription
GET    /api/subscriptions              - List subscriptions
POST   /api/subscriptions/{id}/pause   - Pause
POST   /api/subscriptions/{id}/resume  - Resume
POST   /api/subscriptions/{id}/cancel  - Cancel

GET    /api/my-certificates           - My certificates
GET    /api/certificates/{id}         - Get certificate
POST   /api/certificates/{id}/download - Download PDF

POST   /api/webhooks/stripe            - Stripe events
POST   /api/webhooks/paymob            - PayMob events
```

## Database Tables

| Table | Purpose |
|-------|---------|
| users | User accounts with roles |
| campaigns | Campaign records |
| donations | Donation records |
| subscriptions | Recurring donations |
| volunteers | Volunteer records |
| volunteer_schedules | Work schedules |
| certificates | Generated certificates |
| impact_reports | Campaign reports |
| audit_logs | Transaction audit trail |
| jobs | Queue jobs (database driver) |
| failed_jobs | Failed jobs |

## Common Commands

```bash
# Development
php artisan serve                      # Start server
npm run dev                            # Build assets
php artisan queue:work                 # Process jobs
php artisan tinker                     # Interactive shell

# Database
php artisan migrate                    # Run migrations
php artisan migrate:rollback           # Undo migrations
php artisan db:seed                    # Seed data
php artisan migrate:refresh            # Fresh database

# Queue
php artisan queue:work                 # Start worker
php artisan queue:failed               # View failed jobs
php artisan queue:retry {id}           # Retry job
php artisan queue:forget {id}          # Forget job

# Testing
php artisan test                       # Run tests
php artisan test --filter=DonationTest # Specific test

# Cache
php artisan cache:clear               # Clear cache
php artisan config:cache              # Cache config
php artisan route:cache               # Cache routes
php artisan view:cache                # Cache views

# Logs
tail -f storage/logs/laravel.log      # Live logs
grep ERROR storage/logs/laravel.log   # Find errors
```

## Payment Flow Diagram

```
User → POST /api/donations
        ↓
   Validate Input
        ↓
   Check Idempotency Key
        ↓
   Create Donation (pending)
        ↓
   DonationService::processDonation()
        ↓
   Select Payment Driver
        ├─ Stripe: Create PaymentIntent
        └─ PayMob: Call API
        ↓
   Update Donation (status, transaction_id)
        ↓
   Return 201 Response

[Later] Payment Webhook Received
        ↓
   Verify Signature
        ↓
   Check Duplicate Transaction
        ↓
   Update Donation Status
        ↓
   Dispatch DonationReceived Event
        ↓
   Queue 3 Jobs:
   ├─ GenerateCertificatePDF
   ├─ SendDonationConfirmationEmail
   └─ UpdateCampaignLedger
        ↓
   Log to AuditLog
```

## Webhook Events

### Stripe
- `payment_intent.succeeded` → Donation completed
- `payment_intent.payment_failed` → Donation failed
- `customer.subscription.created` → Subscription created
- `customer.subscription.updated` → Subscription updated
- `customer.subscription.deleted` → Subscription cancelled
- `charge.refunded` → Donation refunded

### PayMob
- `transaction_processed` → Payment success
- `transaction_failed` → Payment failed
- `subscription_renew` → Auto-renewal
- `subscription_cancel` → Cancelled

## Debugging Tips

```bash
# View logs
tail -f storage/logs/laravel.log

# Check queue
SELECT COUNT(*) FROM jobs;

# Failed jobs
php artisan queue:failed

# Database transactions
SELECT * FROM audit_logs ORDER BY created_at DESC LIMIT 20;

# Webhook test (ngrok)
ngrok http 8000

# Payment provider tests
curl -X POST http://localhost:8000/api/donations \
  -H "Authorization: Bearer {token}" \
  -d '{"campaign_id": 1, "amount": 100, ...}'
```

## Error Codes

| Code | Meaning |
|------|---------|
| 200 | Success |
| 201 | Created |
| 400 | Bad Request |
| 401 | Unauthorized |
| 403 | Forbidden |
| 404 | Not Found |
| 422 | Validation Error |
| 500 | Server Error |

## Important Notes

1. **Idempotency Key**: Always use for payments to prevent duplicates
2. **Webhook Signature**: Always verify before processing
3. **Database Driver**: Queue uses database driver (already configured)
4. **Audit Logging**: All financial transactions logged automatically
5. **Email Driver**: Set to 'log' in development (storage/logs/laravel.log)
6. **Certificate Generation**: Requires DomPDF (auto-included)
7. **Real-Time Updates**: Livewire automatically polls (no WebSocket needed)

## Scaling Considerations

- Use Redis instead of database for caching
- Use supervised workers for production queue
- Add database replication for read scaling
- Implement rate limiting on API endpoints
- Use CDN for certificate storage
- Monitor queue depth and worker health
- Set up log aggregation (ELK, Datadog, etc)
- Configure database backup strategy

## Security Reminders

- ✅ Idempotency keys prevent duplicates
- ✅ Webhook signatures verify authenticity
- ✅ Audit logs track all transactions
- ✅ Policies enforce authorization
- ✅ Validation on all inputs
- ✅ HTTPS required for payment providers
- ✅ Store secrets in .env only
- ✅ Rotate payment API keys regularly
