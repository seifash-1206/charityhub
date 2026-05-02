# Queue System & Background Jobs

## Overview
All time-consuming operations run asynchronously via Laravel's queue system.

## Configuration
Database queue driver already configured in `.env`:
```
QUEUE_CONNECTION=database
```

## Jobs

### GenerateCertificatePDF
Generates personalized PDF certificates with QR codes.
- Triggered: On successful donation
- Output: `storage/app/certificates/{certificate_id}.pdf`
- QR Code: Encodes certificate ID for verification

### SendDonationConfirmationEmail
Sends donation receipt and certificate link to donor.
- Triggered: On successful donation
- Template: `resources/views/donation-confirmation.blade.php`
- Includes: Amount, campaign name, transaction ID, certificate download link

### UpdateCampaignLedger
Updates campaign's current_amount and progress percentage.
- Triggered: On successful donation
- Operation: Atomic increment to prevent race conditions
- Audit: Logs to audit_logs table

### ExportCampaignReport
Generates CSV report of all campaign donations.
- Manual dispatch: `Artisan::call('queue:work')`
- Output: `storage/app/reports/{campaign_id}_{timestamp}.csv`
- Includes: Donor name, amount, date, payment method, status

### SendBulkEmails
Queues multiple emails efficiently.
- For: Newsletter campaigns, impact reports
- Batch size: 100 per job
- Retry policy: 3 attempts with exponential backoff

## Running Workers

### Development
```bash
php artisan queue:work
```

### Production
Use supervisor to manage queue workers:
```bash
[program:charityhub-worker]
process_name=%(program_name)s_%(process_num)02d
command=php /path/to/artisan queue:work --sleep=3 --tries=3 --timeout=90
autostart=true
autorestart=true
numprocs=4
redirect_stderr=true
stdout_logfile=/path/to/logs/queue.log
```

## Monitoring

Check failed jobs:
```bash
php artisan queue:failed
# Retry all failed jobs
php artisan queue:retry all
```

Check queue status:
```bash
SELECT COUNT(*) FROM jobs;  # Pending jobs
SELECT COUNT(*) FROM failed_jobs;  # Failed jobs
```

## Job Retry Policy

| Job | Max Attempts | Timeout |
|-----|-------------|---------|
| GenerateCertificatePDF | 3 | 60s |
| SendDonationConfirmationEmail | 5 | 30s |
| UpdateCampaignLedger | 2 | 10s |
| ExportCampaignReport | 2 | 120s |
| SendBulkEmails | 3 | 45s |

## Job Failure Handling

Failed jobs:
1. Logged to `failed_jobs` table
2. Admin notified via email (implement in job's `failed()` method)
3. Manual retry: `php artisan queue:retry {id}`

## Example: Manual Job Dispatch

```php
use App\GenerateCertificatePDF;
use Illuminate\Support\Facades\Bus;

Bus::dispatch(new GenerateCertificatePDF($certificate));
```

## Example: Chaining Jobs

```php
Bus::chain([
    new GenerateCertificatePDF($certificate),
    new SendDonationConfirmationEmail($donation),
    new UpdateCampaignLedger($donation),
])->dispatch();
```
