# CharityHub - Deployment Checklist

## Pre-Deployment (Development Environment)

### Environment & Dependencies
- [ ] PHP 8.2+ installed and verified
- [ ] MySQL 8.0+ installed and running
- [ ] Composer installed and updated
- [ ] Node.js 18+ installed
- [ ] Git repository cloned
- [ ] `.env` file created from `.env.example`
- [ ] `composer install` completed successfully
- [ ] `npm install` completed successfully

### Laravel Setup
- [ ] `php artisan key:generate` executed
- [ ] Database created: `CREATE DATABASE charityhub;`
- [ ] Migrations run: `php artisan migrate`
- [ ] Database seeding (optional): `php artisan db:seed`
- [ ] Storage link created: `php artisan storage:link`
- [ ] Views cached (if needed): `php artisan view:cache`

### Payment Provider Setup

#### Stripe
- [ ] Stripe account created at https://stripe.com
- [ ] API Keys obtained from Dashboard
- [ ] Test mode keys added to `.env`:
  ```
  STRIPE_PUBLIC_KEY=pk_test_...
  STRIPE_SECRET_KEY=sk_test_...
  ```
- [ ] Webhook signing secret obtained
- [ ] Webhook secret added to `.env`:
  ```
  STRIPE_WEBHOOK_SECRET=whsec_...
  ```
- [ ] Webhook endpoint configured in Stripe Dashboard (see below)

#### PayMob
- [ ] PayMob account created at https://paymob.com (or skip if using Stripe)
- [ ] API credentials obtained
- [ ] Integration ID, API Key, HMAC Secret added to `.env`:
  ```
  PAYMOB_API_KEY=...
  PAYMOB_INTEGRATION_ID=...
  PAYMOB_HMAC_SECRET=...
  ```

### Queue & Mail Configuration
- [ ] Queue driver confirmed as database: `QUEUE_CONNECTION=database`
- [ ] Mail driver set to log for development: `MAIL_MAILER=log`
- [ ] Queue tables created (included in migrations)
- [ ] `php artisan queue:work` runs without errors

### Livewire Setup
- [ ] Livewire installed: `composer require livewire/livewire`
- [ ] `php artisan livewire:publish` executed
- [ ] Blade layouts include `@livewireStyles` and `@livewireScripts`

### Local Testing
- [ ] `php artisan serve` starts cleanly
- [ ] `npm run dev` builds assets successfully
- [ ] `php artisan queue:work` processes jobs
- [ ] Authentication endpoints tested (login/register)
- [ ] Donation flow tested end-to-end
- [ ] Webhooks tested locally (use ngrok)
- [ ] Certificate generation verified
- [ ] Email logs checked in `storage/logs/laravel.log`

---

## Webhook Configuration

### Stripe Webhook Setup
1. Go to Stripe Dashboard → Developers → Webhooks
2. Add endpoint:
   - **Endpoint URL**: `https://yourdomain.com/api/webhooks/stripe`
   - **Events**: Select these events:
     - `payment_intent.succeeded`
     - `payment_intent.payment_failed`
     - `customer.subscription.created`
     - `customer.subscription.updated`
     - `customer.subscription.deleted`
     - `charge.refunded`
3. Copy webhook signing secret to `.env` as `STRIPE_WEBHOOK_SECRET`

### PayMob Webhook Setup (if used)
1. Go to PayMob Dashboard → Settings → Webhooks
2. Add endpoint:
   - **URL**: `https://yourdomain.com/api/webhooks/paymob`
   - **Events**: Select transaction and subscription events
3. Copy HMAC secret to `.env` as `PAYMOB_HMAC_SECRET`

---

## Production Deployment

### Server Setup
- [ ] Ubuntu 20.04+ LTS or equivalent server
- [ ] SSH access configured
- [ ] Firewall rules: Allow ports 80, 443
- [ ] SSL/TLS certificate installed (Let's Encrypt or similar)
- [ ] Web server (Nginx recommended)
- [ ] PHP 8.2+ with FPM installed
- [ ] MySQL 8.0+ installed and secured
- [ ] Redis installed (optional, for caching/sessions)
- [ ] Supervisor installed (for queue workers)

### Code Deployment
- [ ] Repository cloned to `/var/www/charityhub`
- [ ] File permissions set:
  ```bash
  chown -R www-data:www-data /var/www/charityhub
  chmod -R 755 /var/www/charityhub
  chmod -R 775 /var/www/charityhub/storage
  chmod -R 775 /var/www/charityhub/bootstrap/cache
  ```
- [ ] `.env` file created with production values
- [ ] `.env` permissions secured:
  ```bash
  chmod 600 /var/www/charityhub/.env
  ```

### Production Environment Variables
- [ ] `APP_ENV=production`
- [ ] `APP_DEBUG=false`
- [ ] `APP_KEY` generated (never commit!)
- [ ] `DB_CONNECTION=mysql`
- [ ] `DB_HOST`, `DB_DATABASE`, `DB_USERNAME`, `DB_PASSWORD` set
- [ ] `MAIL_MAILER=smtp` (or AWS SES, Mailgun, etc.)
- [ ] `MAIL_FROM_ADDRESS` set to organization email
- [ ] `PAYMENT_DRIVER` selected (stripe or paymob)
- [ ] Payment provider credentials securely stored
- [ ] `SESSION_DRIVER=cookie` or `database`
- [ ] `CACHE_STORE=redis` (if Redis available)
- [ ] `QUEUE_CONNECTION=database` (or redis if available)

### Database Setup
- [ ] MySQL database created and optimized
- [ ] Migrations executed: `php artisan migrate`
- [ ] Database user created with minimal privileges
- [ ] Backups scheduled via cron job
- [ ] Binary logging enabled for backups
- [ ] Character set: UTF8MB4

### Web Server Configuration (Nginx)
- [ ] SSL certificate configured
- [ ] HTTP redirects to HTTPS
- [ ] Document root points to `/var/www/charityhub/public`
- [ ] Gzip compression enabled
- [ ] Cache headers configured
- [ ] Rate limiting configured:
  ```nginx
  limit_req_zone $binary_remote_addr zone=api:10m rate=100r/m;
  limit_req zone=api burst=200;
  ```

### Queue Workers
- [ ] Supervisor configuration created at `/etc/supervisor/conf.d/charityhub.conf`
- [ ] Configuration includes:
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
- [ ] Supervisor reloaded and started:
  ```bash
  sudo supervisorctl reread
  sudo supervisorctl update
  sudo supervisorctl start charityhub-worker:*
  ```

### Laravel Optimization
- [ ] Config cached: `php artisan config:cache`
- [ ] Routes cached: `php artisan route:cache`
- [ ] Autoload optimized: `composer install --optimize-autoloader --no-dev`
- [ ] Assets built: `npm run build`
- [ ] Opcache enabled in PHP configuration

### Monitoring & Logging
- [ ] Log rotation configured via logrotate:
  ```
  /var/log/charityhub/*.log {
      daily
      missingok
      rotate 14
      compress
      delaycompress
      notifempty
      create 0640 www-data www-data
      sharedscripts
      postrotate
          supervisorctl restart charityhub-worker:*
      endscript
  }
  ```
- [ ] Uptime monitoring configured (UptimeRobot, Pingdom, etc.)
- [ ] Error monitoring configured (Sentry, Rollbar, etc.)
- [ ] APM monitoring configured (New Relic, DataDog, etc.)
- [ ] Logs aggregated to centralized service

### Security Hardening
- [ ] Firewall configured (UFW):
  ```bash
  sudo ufw default deny incoming
  sudo ufw default allow outgoing
  sudo ufw allow 22/tcp   # SSH
  sudo ufw allow 80/tcp   # HTTP
  sudo ufw allow 443/tcp  # HTTPS
  ```
- [ ] SSH key-based authentication enabled
- [ ] Root login disabled
- [ ] Fail2ban installed and configured
- [ ] File integrity monitoring (optional)
- [ ] Security headers configured (HSTS, CSP, etc.)
- [ ] CORS configured if frontend separate

### Database Security
- [ ] Database user restricted to application database only
- [ ] Strong password for database user
- [ ] Remote database connections disabled (if not needed)
- [ ] Database backups encrypted
- [ ] Binary logging enabled
- [ ] Replication configured (if high availability needed)

### Payment Security
- [ ] API keys rotated if previously exposed
- [ ] API keys never committed to version control
- [ ] Webhook signatures verified in code
- [ ] SSL certificate verified for API calls
- [ ] IP whitelisting configured (if available from provider)
- [ ] Rate limiting on payment endpoints
- [ ] PCI compliance checklist reviewed

---

## Post-Deployment Verification

### Functionality Tests
- [ ] Registration endpoint works
- [ ] Login returns valid token
- [ ] Campaign listing returns data
- [ ] Donation creation succeeds
- [ ] Payment webhooks received successfully
- [ ] Donation confirmation email logged
- [ ] Certificate PDF generated
- [ ] Campaign progress updated in real-time

### Performance Tests
- [ ] Page load time < 2 seconds
- [ ] API response time < 500ms
- [ ] Donation processing time < 1 second
- [ ] Database queries optimized (check slow query log)
- [ ] Unused assets not loaded

### Security Tests
- [ ] HTTPS working correctly
- [ ] Security headers present
- [ ] OWASP Top 10 checks passed
- [ ] SQL injection attempts blocked
- [ ] XSS attempts blocked
- [ ] CSRF tokens validated

### Monitoring Verification
- [ ] Logs writing correctly
- [ ] Error monitoring receives events
- [ ] Uptime monitor shows 100% availability
- [ ] Backup jobs completing successfully
- [ ] Queue workers running without errors

---

## Ongoing Maintenance

### Daily
- [ ] Monitor error logs for critical issues
- [ ] Check queue depth: `SELECT COUNT(*) FROM jobs;`
- [ ] Verify queue workers are running: `supervisorctl status charityhub-worker:*`

### Weekly
- [ ] Review failed jobs: `php artisan queue:failed`
- [ ] Check database backup completion
- [ ] Monitor server resources (CPU, memory, disk)
- [ ] Review security logs

### Monthly
- [ ] Update dependencies: `composer update`, `npm update`
- [ ] Review and optimize slow queries
- [ ] Rotate API keys if policy requires
- [ ] Update SSL certificate (if needed)
- [ ] Review audit logs for suspicious activity

### Quarterly
- [ ] Security audit
- [ ] Performance profiling
- [ ] Database optimization (ANALYZE, OPTIMIZE)
- [ ] Disaster recovery test
- [ ] Capacity planning review

### Annually
- [ ] Penetration testing
- [ ] PCI compliance audit
- [ ] Architecture review
- [ ] Backup restoration test
- [ ] Security patches audit

---

## Troubleshooting Checklist

### 502 Bad Gateway
- [ ] PHP-FPM running: `sudo systemctl status php8.2-fpm`
- [ ] Nginx configuration valid: `sudo nginx -t`
- [ ] Queue workers running: `supervisorctl status`
- [ ] Database connection working

### Queue Jobs Not Processing
- [ ] Worker running: `supervisorctl status charityhub-worker:*`
- [ ] Database jobs table not full: `SELECT COUNT(*) FROM jobs;`
- [ ] Job timeout not too short: Check `--timeout` parameter
- [ ] Check worker logs: `tail -f /var/log/charityhub/worker.log`

### Payment Webhooks Not Received
- [ ] Webhook URL correct in provider dashboard
- [ ] HTTPS working and valid certificate
- [ ] Webhook secret matches .env value
- [ ] Firewall not blocking webhook IPs
- [ ] Check application logs for webhook errors

### Emails Not Sending
- [ ] Mail driver configured: `MAIL_MAILER=smtp`
- [ ] SMTP credentials correct
- [ ] Check log file: `tail -f storage/logs/laravel.log`
- [ ] Queue worker running for mail jobs
- [ ] Verify email not in spam folder

### Database Connection Failed
- [ ] MySQL running: `sudo systemctl status mysql`
- [ ] Database exists: `SHOW DATABASES;`
- [ ] User privileges: `SHOW GRANTS FOR 'user'@'%';`
- [ ] Connection parameters match .env

---

## Success Criteria

- [x] Application running on production server
- [x] All endpoints responding correctly
- [x] Payment processing working end-to-end
- [x] Webhooks received and processed
- [x] Queue jobs completing successfully
- [x] Certificates generating correctly
- [x] Emails being sent
- [x] Real-time updates working
- [x] Logs writing without errors
- [x] Backups running on schedule
- [x] Monitoring alerting on issues
- [x] Zero critical security vulnerabilities
- [x] Performance metrics within targets

---

**Date Completed**: ________________

**Deployed By**: ________________

**Sign-off**: ________________
