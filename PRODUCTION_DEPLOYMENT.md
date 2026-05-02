# CharityHub - Production Deployment Guide

## Pre-Deployment Checklist

### 1. Code & Repository
- [ ] All code committed to main branch
- [ ] No secrets in repository
- [ ] Environment files (.env.example) created
- [ ] Dependencies locked (composer.lock, package-lock.json)
- [ ] Tests passing
- [ ] Code review completed

### 2. Environment Setup
- [ ] Production server provisioned
- [ ] PHP 8.2+ installed
- [ ] MySQL 8.0+ installed
- [ ] Redis installed (optional)
- [ ] Nginx/Apache configured
- [ ] SSL certificate installed
- [ ] Firewall configured

### 3. Payment Provider Setup
- [ ] Stripe account created
- [ ] Stripe API keys configured
- [ ] Stripe webhook URL registered
- [ ] PayMob account created (if applicable)
- [ ] PayMob API credentials configured
- [ ] PayMob webhook URL registered

### 4. Google Maps Setup
- [ ] Google Cloud project created
- [ ] Maps API enabled
- [ ] API key generated
- [ ] Key restrictions configured
- [ ] Billing enabled

### 5. Email Service Setup
- [ ] SMTP provider configured (SendGrid, AWS SES, etc.)
- [ ] SMTP credentials added to .env
- [ ] Transactional email templates created
- [ ] Sender email verified

### 6. Queue & Background Jobs
- [ ] Supervisor installed
- [ ] Queue worker configuration created
- [ ] Log rotation configured
- [ ] Database for queue prepared

### 7. Database
- [ ] Database created
- [ ] User with limited permissions created
- [ ] Connection tested
- [ ] Backup strategy defined
- [ ] Replication configured (if multi-server)

### 8. Security
- [ ] SSH keys configured
- [ ] firewall rules set
- [ ] DDoS protection configured
- [ ] SSL certificate renewed (auto-renewal)
- [ ] Backup encryption enabled

---

## Server Setup

### 1. System Dependencies

```bash
sudo apt update && sudo apt upgrade -y
sudo apt install -y php8.2-cli php8.2-fpm php8.2-mysql php8.2-mbstring \
  php8.2-xml php8.2-bcmath php8.2-redis curl git mysql-client unzip
```

### 2. Composer & Node

```bash
curl -sS https://getcomposer.org/installer | php
sudo mv composer.phar /usr/local/bin/composer

curl -fsSL https://deb.nodesource.com/setup_18.x | sudo -E bash -
sudo apt install -y nodejs
```

### 3. Web Server (Nginx)

```bash
sudo apt install -y nginx

# Configure PHP-FPM socket
sudo nano /etc/nginx/sites-available/charityhub
```

**Nginx Configuration:**
```nginx
server {
    listen 80;
    server_name charityhub.com www.charityhub.com;
    
    # Redirect HTTP to HTTPS
    return 301 https://$server_name$request_uri;
}

server {
    listen 443 ssl http2;
    server_name charityhub.com www.charityhub.com;
    
    # SSL Certificates
    ssl_certificate /etc/letsencrypt/live/charityhub.com/fullchain.pem;
    ssl_certificate_key /etc/letsencrypt/live/charityhub.com/privkey.pem;
    
    root /var/www/charityhub/public;
    index index.php index.html;
    
    # Security headers
    add_header X-Frame-Options "SAMEORIGIN" always;
    add_header X-Content-Type-Options "nosniff" always;
    add_header X-XSS-Protection "1; mode=block" always;
    add_header Referrer-Policy "no-referrer-when-downgrade" always;
    add_header Content-Security-Policy "default-src 'self' http: https: data: blob: 'unsafe-inline'" always;
    
    location / {
        try_files $uri $uri/ /index.php?$query_string;
    }
    
    location ~ \.php$ {
        fastcgi_pass unix:/run/php/php8.2-fpm.sock;
        fastcgi_param SCRIPT_FILENAME $realpath_root$fastcgi_script_name;
        include fastcgi_params;
    }
    
    # Deny access to .env and other sensitive files
    location ~ /\. {
        deny all;
    }
}
```

Enable site:
```bash
sudo ln -s /etc/nginx/sites-available/charityhub /etc/nginx/sites-enabled/
sudo systemctl restart nginx
```

### 4. SSL Certificate (Let's Encrypt)

```bash
sudo apt install -y certbot python3-certbot-nginx
sudo certbot certonly --nginx -d charityhub.com -d www.charityhub.com
```

Auto-renewal:
```bash
sudo systemctl enable certbot.timer
```

### 5. MySQL Setup

```bash
sudo mysql -u root -p

CREATE DATABASE charityhub;
CREATE USER 'charityhub_user'@'localhost' IDENTIFIED BY 'secure_password';
GRANT ALL PRIVILEGES ON charityhub.* TO 'charityhub_user'@'localhost';
FLUSH PRIVILEGES;
EXIT;
```

---

## Application Deployment

### 1. Clone Repository

```bash
cd /var/www
sudo git clone https://github.com/your-org/charityhub.git
cd charityhub
sudo chown -R www-data:www-data .
sudo chmod -R 775 storage bootstrap/cache
```

### 2. Install Dependencies

```bash
composer install --no-dev --optimize-autoloader
npm install && npm run build
```

### 3. Environment Configuration

```bash
cp .env.example .env
php artisan key:generate
```

**.env Production Configuration:**
```
APP_ENV=production
APP_DEBUG=false
APP_URL=https://charityhub.com

DB_CONNECTION=mysql
DB_HOST=localhost
DB_PORT=3306
DB_DATABASE=charityhub
DB_USERNAME=charityhub_user
DB_PASSWORD=secure_password

CACHE_DRIVER=redis
SESSION_DRIVER=redis
QUEUE_CONNECTION=database

MAIL_MAILER=smtp
MAIL_HOST=smtp.sendgrid.net
MAIL_PORT=587
MAIL_USERNAME=apikey
MAIL_PASSWORD=sendgrid_api_key
MAIL_FROM_ADDRESS=noreply@charityhub.com
MAIL_FROM_NAME="CharityHub"

PAYMENT_DRIVER=stripe
STRIPE_PUBLIC_KEY=pk_live_...
STRIPE_SECRET_KEY=sk_live_...
STRIPE_WEBHOOK_SECRET=whsec_...

PAYMOB_API_KEY=...
PAYMOB_INTEGRATION_ID=...
PAYMOB_HMAC_SECRET=...

GOOGLE_MAPS_API_KEY=AIza...
```

### 4. Run Migrations

```bash
php artisan migrate --force
php artisan db:seed --class=ProductionSeeder  # If you have seed data
```

### 5. Setup Storage

```bash
sudo mkdir -p storage/app/public/campaigns storage/app/public/galleries
sudo chown -R www-data:www-data storage
chmod -R 775 storage

php artisan storage:link
```

### 6. Cache & Configuration

```bash
php artisan config:cache
php artisan route:cache
php artisan view:cache
```

---

## Queue Worker Setup (Supervisor)

### 1. Install Supervisor

```bash
sudo apt install -y supervisor
```

### 2. Create Configuration

```bash
sudo nano /etc/supervisor/conf.d/charityhub.conf
```

**Configuration:**
```ini
[program:charityhub-worker]
process_name=%(program_name)s_%(process_num)02d
command=php /var/www/charityhub/artisan queue:work database --sleep=3 --tries=3 --timeout=90
autostart=true
autorestart=true
numprocs=4
redirect_stderr=true
stdout_logfile=/var/log/charityhub-worker.log
stopwaitsecs=3600

[program:charityhub-schedule]
process_name=%(program_name)s
command=php /var/www/charityhub/artisan schedule:work
autostart=true
autorestart=true
redirect_stderr=true
stdout_logfile=/var/log/charityhub-schedule.log
stopwaitsecs=60
```

### 3. Start Workers

```bash
sudo supervisorctl reread
sudo supervisorctl update
sudo supervisorctl start charityhub-worker:*
sudo supervisorctl start charityhub-schedule
```

Check status:
```bash
sudo supervisorctl status
```

---

## Monitoring & Logging

### 1. Log Rotation

Create `/etc/logrotate.d/charityhub`:

```
/var/www/charityhub/storage/logs/laravel.log
/var/log/charityhub-worker.log
/var/log/charityhub-schedule.log
{
    daily
    missingok
    rotate 14
    compress
    delaycompress
    notifempty
    create 0640 www-data www-data
    sharedscripts
    postrotate
        /usr/lib/php/sessionclean >/dev/null 2>&1 || true
    endscript
}
```

### 2. Monitor Disk Space

```bash
# Check
df -h

# Setup alerts
# Use cron job to check and alert
*/15 * * * * df -h | awk 'NR==2 {if ($5 > 85) print "Disk usage: " $5}' | mail -s "Disk Alert" admin@example.com
```

### 3. Monitor Queue

```bash
# Check queue depth
php artisan queue:failed

# Monitor in real-time
watch -n 5 'php artisan queue:failed | head -20'
```

### 4. Monitor Application Health

```bash
# Setup health check endpoint
GET /health

# Monitor in cron
*/5 * * * * curl https://charityhub.com/health || mail -s "App Down" admin@example.com
```

---

## Backup Strategy

### 1. Database Backups

```bash
# Daily backup (add to crontab)
0 2 * * * mysqldump -u charityhub_user -p'secure_password' charityhub > /backup/charityhub_$(date +\%Y\%m\%d).sql
```

### 2. File Backups

```bash
# Weekly backup
0 3 * * 0 tar -czf /backup/charityhub_files_$(date +\%Y\%m\%d).tar.gz /var/www/charityhub/storage
```

### 3. S3 Backup

```bash
# Upload to S3
0 4 * * * aws s3 cp /backup/charityhub_$(date +\%Y\%m\%d).sql s3://backups/charityhub/ && rm /backup/charityhub_*.sql
```

### 4. Verify Backups

```bash
# Test restore process monthly
0 5 1 * * /scripts/test_restore.sh
```

---

## Deployment Automation

### 1. CI/CD Pipeline (GitHub Actions)

```yaml
# .github/workflows/deploy.yml
name: Deploy to Production

on:
  push:
    branches: [main]

jobs:
  deploy:
    runs-on: ubuntu-latest
    
    steps:
      - uses: actions/checkout@v3
      
      - name: Setup PHP
        uses: shivammathur/setup-php@v2
        with:
          php-version: '8.2'
      
      - name: Install dependencies
        run: |
          composer install --no-dev --optimize-autoloader
          npm ci && npm run build
      
      - name: Run tests
        run: php artisan test
      
      - name: Deploy to server
        uses: appleboy/ssh-action@master
        with:
          host: ${{ secrets.SERVER_HOST }}
          username: ${{ secrets.SERVER_USER }}
          key: ${{ secrets.SERVER_SSH_KEY }}
          script: |
            cd /var/www/charityhub
            git pull origin main
            composer install --no-dev --optimize-autoloader
            npm ci && npm run build
            php artisan migrate --force
            php artisan config:cache
            php artisan route:cache
            php artisan view:cache
            sudo supervisorctl restart charityhub-worker:*
            sudo systemctl reload nginx
```

### 2. Zero-Downtime Deployment

```bash
#!/bin/bash
# scripts/deploy.sh

set -e

echo "Starting deployment..."

# Pull latest code
git pull origin main

# Install dependencies
composer install --no-dev --optimize-autoloader
npm ci && npm run build

# Run migrations in background
php artisan migrate --force --no-interaction &

# Update configuration
php artisan config:cache
php artisan route:cache

# Wait for migrations
wait

# Restart workers gracefully
sudo supervisorctl restart charityhub-worker:*

# Reload web server
sudo systemctl reload nginx

echo "Deployment complete"
```

---

## Rollback Procedure

### 1. Quick Rollback

```bash
git revert HEAD --no-edit
git push origin main
php artisan migrate:rollback
sudo supervisorctl restart charityhub-worker:*
```

### 2. Database Rollback

```bash
# Restore from backup
mysql -u charityhub_user -p'secure_password' charityhub < /backup/charityhub_YYYYMMDD.sql
php artisan migrate:refresh  # If needed
```

---

## Post-Deployment Verification

### 1. Health Checks

```bash
# Check application
curl -I https://charityhub.com

# Check API
curl https://charityhub.com/api/campaigns

# Check webhooks
curl -X GET https://charityhub.com/webhooks/test
```

### 2. Database Verification

```bash
mysql> SELECT COUNT(*) FROM campaigns;
mysql> SELECT COUNT(*) FROM donations;
mysql> SELECT COUNT(*) FROM audit_logs;
```

### 3. Queue Verification

```bash
php artisan queue:failed
php artisan queue:work --sleep=1 --max-jobs=10  # Test a few jobs
```

### 4. Payment Test

1. Create test campaign
2. Make test donation
3. Verify webhook receipt
4. Check certificate generation
5. Verify email sent

### 5. Logs Check

```bash
tail -f /var/www/charityhub/storage/logs/laravel.log
tail -f /var/log/charityhub-worker.log
```

---

## Troubleshooting

### Application Won't Start

```bash
# Check permissions
sudo chown -R www-data:www-data /var/www/charityhub
sudo chmod -R 755 /var/www/charityhub
chmod -R 775 /var/www/charityhub/storage

# Check PHP errors
php -l /var/www/charityhub/public/index.php

# Check Laravel
cd /var/www/charityhub
php artisan config:cache
```

### Queue Jobs Failing

```bash
# Check failed jobs
php artisan queue:failed

# Retry specific job
php artisan queue:retry 1

# Retry all
php artisan queue:retry all

# View worker logs
tail -f /var/log/charityhub-worker.log
```

### Webhook Not Received

```bash
# Verify URL is accessible
curl -v https://charityhub.com/api/webhooks/stripe

# Check firewall
sudo ufw status
sudo ufw allow 443

# Verify DNS
nslookup charityhub.com
```

---

## Security Hardening

### 1. Disable File Listing

```bash
# .htaccess or Nginx config - already configured
```

### 2. Set Strong Permissions

```bash
sudo chmod 644 /var/www/charityhub/config/*
sudo chmod 644 /var/www/charityhub/.env
sudo chmod 755 /var/www/charityhub/bootstrap
```

### 3. Enable Firewall

```bash
sudo ufw enable
sudo ufw allow 22/tcp
sudo ufw allow 80/tcp
sudo ufw allow 443/tcp
```

### 4. Fail2Ban Protection

```bash
sudo apt install -y fail2ban

# Configure for Laravel
sudo nano /etc/fail2ban/jail.local

[laravel-auth]
enabled = true
filter = laravel-auth
port = http,https
logpath = /var/www/charityhub/storage/logs/laravel.log
maxretry = 5
```

### 5. Regular Updates

```bash
# Weekly security updates
sudo apt update && sudo apt upgrade -y

# Update PHP packages
composer update --no-dev
```

---

## Monitoring Tools

- **Sentry**: Error tracking
- **New Relic**: Performance monitoring
- **Datadog**: Infrastructure monitoring
- **Prometheus**: Metrics collection
- **ELK Stack**: Centralized logging

---

## Post-Deployment Checklist

- [ ] Application loads without errors
- [ ] API endpoints responding
- [ ] Database connected and migrated
- [ ] Queue workers running
- [ ] Emails sending correctly
- [ ] Webhooks receiving events
- [ ] SSL certificate valid
- [ ] Logs rotating properly
- [ ] Backups running
- [ ] Monitoring active
- [ ] Health checks passing
- [ ] Performance acceptable
- [ ] No security warnings

---

## Support & Documentation

- **Error Logs**: `/var/www/charityhub/storage/logs/laravel.log`
- **Worker Logs**: `/var/log/charityhub-worker.log`
- **Nginx Logs**: `/var/log/nginx/error.log`
- **MySQL Logs**: `/var/log/mysql/error.log`

---

**Deployment Status: Production Ready** ✅
