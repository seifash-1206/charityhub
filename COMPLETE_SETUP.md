# CharityHub - Complete Setup Guide

## Prerequisites
- PHP 8.2+
- MySQL 8.0+
- Composer
- Node.js 18+
- Git

## Installation

### 1. Clone Repository
```bash
git clone https://github.com/seifash-1206/charityhub.git
cd charityhub
```

### 2. Install Dependencies
```bash
composer install
npm install
```

### 3. Environment Configuration
```bash
cp .env.example .env
php artisan key:generate
```

### 4. Database Setup
```bash
# Create database
mysql -u root -p
CREATE DATABASE charityhub;
EXIT;

# Run migrations
php artisan migrate

# Seed sample data (optional)
php artisan db:seed
```

### 5. Payment Provider Setup

#### Stripe (Recommended for Production)
1. Create Stripe account: https://stripe.com
2. Get API keys from Dashboard
3. Update `.env`:
   ```
   PAYMENT_DRIVER=stripe
   STRIPE_PUBLIC_KEY=pk_test_...
   STRIPE_SECRET_KEY=sk_test_...
   STRIPE_WEBHOOK_SECRET=whsec_...
   ```
4. Add webhook to Stripe:
   - Endpoint: `https://yourdomain.com/api/webhooks/stripe`
   - Events: payment_intent.succeeded, payment_intent.payment_failed, customer.subscription.*
   - Copy webhook signing secret to .env

#### PayMob (For Egyptian Payments)
1. Create PayMob account: https://paymob.com
2. Get integration credentials
3. Update `.env`:
   ```
   PAYMENT_DRIVER=paymob
   PAYMOB_API_KEY=...
   PAYMOB_INTEGRATION_ID=...
   PAYMOB_HMAC_SECRET=...
   PAYMOB_IFRAME_ID=...
   ```

### 6. Queue Configuration
Workers already configured to use database driver. In production:
```bash
# Start queue worker
php artisan queue:work

# For supervisor (recommended in production):
sudo vim /etc/supervisor/conf.d/charityhub-worker.conf
```

Add to supervisor config:
```ini
[program:charityhub-worker]
process_name=%(program_name)s_%(process_num)02d
command=php /var/www/charityhub/artisan queue:work --sleep=3 --tries=3 --timeout=90
autostart=true
autorestart=true
numprocs=4
redirect_stderr=true
stdout_logfile=/var/log/charityhub/worker.log
```

Then restart supervisor:
```bash
sudo supervisorctl reread
sudo supervisorctl update
sudo supervisorctl start charityhub-worker:*
```

### 7. Livewire Setup (for Real-Time Features)
```bash
composer require livewire/livewire
php artisan livewire:publish
```

### 8. Generate App Key
```bash
php artisan key:generate
```

### 9. Create Storage Links
```bash
php artisan storage:link
```

## Running the Application

### Development
```bash
# Terminal 1: Start Laravel server
php artisan serve

# Terminal 2: Start Vite for frontend assets
npm run dev

# Terminal 3: Start queue worker
php artisan queue:work

# Terminal 4: Start queue listener (optional, for emails)
php artisan queue:listen
```

### Production
```bash
# Install dependencies
composer install --optimize-autoloader --no-dev

# Build frontend
npm run build

# Clear caches
php artisan optimize

# Start queue workers (via supervisor)
# Already configured above

# Configure web server (nginx/Apache)
# Point to /public directory
```

## Testing

### Run Tests
```bash
php artisan test
php artisan test --filter=DonationTest
```

### Test Payment Webhooks Locally
1. Install ngrok: https://ngrok.com
2. Tunnel local server:
   ```bash
   ngrok http 8000
   ```
3. Update webhook URL in Stripe/PayMob dashboard
4. Test webhooks from dashboard

### Manual API Testing
```bash
# Register user
curl -X POST http://localhost:8000/api/auth/register \
  -H "Content-Type: application/json" \
  -d '{
    "name": "Test User",
    "email": "test@example.com",
    "password": "password123",
    "password_confirmation": "password123"
  }'

# Login
curl -X POST http://localhost:8000/api/auth/login \
  -H "Content-Type: application/json" \
  -d '{
    "email": "test@example.com",
    "password": "password123"
  }'

# Create donation (requires auth token)
curl -X POST http://localhost:8000/api/donations \
  -H "Authorization: Bearer {token}" \
  -H "Content-Type: application/json" \
  -d '{
    "campaign_id": 1,
    "amount": 500,
    "currency": "USD",
    "payment_method": "credit_card"
  }'
```

## File Structure

```
charityhub/
├── app/
│   ├── Models/              # Eloquent models
│   ├── Http/
│   │   ├── Controllers/     # API & webhook controllers
│   │   ├── Middleware/      # Auth, CORS, etc
│   │   └── Requests/        # Form request validation
│   ├── Services/            # Business logic
│   ├── Events/              # Event classes
│   ├── Listeners/           # Event listeners
│   ├── Jobs/                # Queue jobs
│   ├── Policies/            # Authorization policies
│   └── Providers/           # Service providers
├── database/
│   ├── migrations/          # Database migrations
│   ├── seeders/             # Database seeders
│   └── factories/           # Model factories
├── routes/
│   ├── api.php              # API routes
│   └── web.php              # Web routes
├── resources/
│   ├── views/               # Blade templates
│   └── css/                 # Stylesheets
├── storage/
│   └── app/
│       ├── certificates/    # Generated PDFs
│       └── reports/         # CSV exports
├── tests/                   # Test files
└── config/
    ├── services.php         # Payment provider config
    └── queue.php            # Queue configuration
```

## Troubleshooting

### Database Connection Error
```bash
# Check MySQL is running
mysql -u root -p

# Reset database
php artisan migrate:refresh --seed
```

### Queue Jobs Not Processing
```bash
# Check queue:
php artisan queue:failed

# Retry failed jobs:
php artisan queue:retry all

# Restart worker:
php artisan queue:work
```

### Payment Webhook Not Receiving
1. Check ngrok tunnel is active
2. Verify webhook URL in provider dashboard
3. Check logs: `storage/logs/laravel.log`
4. Verify webhook secret in .env matches provider

### Certificates Not Generating
1. Ensure DomPDF is installed: `composer require barryvdh/laravel-dompdf`
2. Check storage directory is writable: `chmod -R 755 storage/`
3. Check queue worker is running
4. Check logs for DomPDF errors

## Security Checklist

- [ ] Change APP_KEY (done by `php artisan key:generate`)
- [ ] Set APP_DEBUG=false in production
- [ ] Configure HTTPS/SSL
- [ ] Enable CSRF protection (default)
- [ ] Set up rate limiting on API endpoints
- [ ] Enable query logging only in development
- [ ] Rotate payment API keys regularly
- [ ] Use strong database passwords
- [ ] Enable audit logging for financial transactions
- [ ] Set up regular database backups

## Monitoring

### Logs
```bash
# Check application logs
tail -f storage/logs/laravel.log

# Filter for errors
grep ERROR storage/logs/laravel.log

# Filter for financial transactions
grep DONATION storage/logs/laravel.log
```

### Database Queries
```bash
# Check failed jobs
php artisan queue:failed

# Check audit logs
mysql charityhub -u root -p -e "SELECT * FROM audit_logs ORDER BY created_at DESC LIMIT 20;"

# Check payment transactions
mysql charityhub -u root -p -e "SELECT * FROM donations WHERE status='completed' ORDER BY created_at DESC;"
```

## Performance Optimization

### Caching
```bash
# Clear all caches
php artisan cache:clear

# Cache config (recommended in production)
php artisan config:cache

# Cache routes
php artisan route:cache

# Cache views
php artisan view:cache
```

### Database Optimization
```bash
# Add indexes (migrations already include them)
php artisan migrate

# Monitor slow queries
SET SESSION long_query_time = 2;
SET GLOBAL log_queries_not_using_indexes = ON;
```

### Asset Optimization
```bash
# Minify CSS/JS
npm run build

# Gzip compression (configure in nginx/Apache)
```

## Support

For issues, check:
1. API_COMPLETE_GUIDE.md - API endpoint documentation
2. PAYMENT_INTEGRATION.md - Payment setup
3. QUEUE_JOBS.md - Background job configuration
4. LIVEWIRE_REALTIME.md - Real-time features

For bugs, open GitHub issue with logs attached.
