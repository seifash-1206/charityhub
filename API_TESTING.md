# API Testing Guide

## Prerequisites

```bash
# Start development server
php artisan serve

# In another terminal, start queue
php artisan queue:listen

# Or start everything with
composer run dev
```

API base URL: `http://localhost:8000/api`

## Authentication

### 1. Register New User

```bash
curl -X POST http://localhost:8000/api/auth/register \
  -H "Content-Type: application/json" \
  -d '{
    "name": "John Donor",
    "email": "john@example.com",
    "password": "password123",
    "password_confirmation": "password123",
    "role": "donor"
  }'
```

Response:
```json
{
  "user": {
    "id": 1,
    "name": "John Donor",
    "email": "john@example.com",
    "role": "donor",
    "is_active": true
  },
  "token": "1|ABC123..."
}
```

### 2. Login

```bash
curl -X POST http://localhost:8000/api/auth/login \
  -H "Content-Type: application/json" \
  -d '{
    "email": "john@example.com",
    "password": "password123"
  }'
```

**Store token for subsequent requests:**
```bash
export TOKEN="1|ABC123..."
```

### 3. Get Current User

```bash
curl -X GET http://localhost:8000/api/auth/user \
  -H "Authorization: Bearer $TOKEN"
```

## Campaigns

### List All Campaigns

```bash
curl -X GET "http://localhost:8000/api/campaigns?page=1&per_page=15" \
  -H "Authorization: Bearer $TOKEN"
```

### Create Campaign

```bash
curl -X POST http://localhost:8000/api/campaigns \
  -H "Authorization: Bearer $TOKEN" \
  -H "Content-Type: application/json" \
  -d '{
    "title": "Build a School",
    "description": "Help us build a school for underprivileged children",
    "detailed_content": "Lorem ipsum dolor sit amet...",
    "goal_amount": 50000,
    "deadline": "2025-12-31T23:59:59Z",
    "category": "education",
    "image_url": "https://example.com/image.jpg",
    "beneficiary_count": 200
  }'
```

### Get Single Campaign

```bash
curl -X GET http://localhost:8000/api/campaigns/1 \
  -H "Authorization: Bearer $TOKEN"
```

### Update Campaign

```bash
curl -X PUT http://localhost:8000/api/campaigns/1 \
  -H "Authorization: Bearer $TOKEN" \
  -H "Content-Type: application/json" \
  -d '{
    "title": "Build a School - Updated",
    "status": "active"
  }'
```

### Delete Campaign

```bash
curl -X DELETE http://localhost:8000/api/campaigns/1 \
  -H "Authorization: Bearer $TOKEN"
```

## Donations

### Make Donation

```bash
curl -X POST http://localhost:8000/api/donations \
  -H "Authorization: Bearer $TOKEN" \
  -H "Content-Type: application/json" \
  -d '{
    "campaign_id": 1,
    "amount": 100,
    "payment_method": "credit_card",
    "idempotency_key": "donation_2024_001",
    "notes": "Supporting your cause",
    "currency": "USD"
  }'
```

**Important:** The `idempotency_key` ensures idempotency. Use the same key to retrieve an existing donation instead of creating a duplicate.

### Get User Donations

```bash
curl -X GET "http://localhost:8000/api/my-donations?page=1" \
  -H "Authorization: Bearer $TOKEN"
```

### Refund Donation

```bash
curl -X POST http://localhost:8000/api/donations/1/refund \
  -H "Authorization: Bearer $TOKEN"
```

### Admin: View All Donations

```bash
curl -X GET "http://localhost:8000/api/donations?page=1" \
  -H "Authorization: Bearer $TOKEN"
```

## Subscriptions

### Create Recurring Donation

```bash
curl -X POST http://localhost:8000/api/subscriptions \
  -H "Authorization: Bearer $TOKEN" \
  -H "Content-Type: application/json" \
  -d '{
    "campaign_id": 1,
    "amount": 50,
    "frequency": "monthly"
  }'
```

Supported frequencies: `weekly`, `monthly`, `yearly`

### List User Subscriptions

```bash
curl -X GET "http://localhost:8000/api/subscriptions?page=1" \
  -H "Authorization: Bearer $TOKEN"
```

### Pause Subscription

```bash
curl -X POST http://localhost:8000/api/subscriptions/1/pause \
  -H "Authorization: Bearer $TOKEN"
```

### Resume Subscription

```bash
curl -X POST http://localhost:8000/api/subscriptions/1/resume \
  -H "Authorization: Bearer $TOKEN"
```

### Cancel Subscription

```bash
curl -X POST http://localhost:8000/api/subscriptions/1/cancel \
  -H "Authorization: Bearer $TOKEN"
```

## Volunteering

### Register as Volunteer for Campaign

```bash
curl -X POST http://localhost:8000/api/campaigns/1/volunteer \
  -H "Authorization: Bearer $TOKEN" \
  -H "Content-Type: application/json" \
  -d '{
    "skills": "Teaching, mentoring, community engagement"
  }'
```

### Schedule Volunteer Work

```bash
curl -X POST http://localhost:8000/api/campaigns/1/schedule-work \
  -H "Authorization: Bearer $TOKEN" \
  -H "Content-Type: application/json" \
  -d '{
    "date": "2025-06-15T09:00:00Z",
    "hours": 4,
    "description": "Teaching mathematics class"
  }'
```

### Mark Schedule as Completed

```bash
curl -X POST http://localhost:8000/api/volunteer-schedules/1/complete \
  -H "Authorization: Bearer $TOKEN"
```

This updates the volunteer's total hours.

### Get User Volunteering History

```bash
curl -X GET "http://localhost:8000/api/my-volunteering?page=1" \
  -H "Authorization: Bearer $TOKEN"
```

### Get Campaign Volunteers

```bash
curl -X GET "http://localhost:8000/api/campaigns/1/volunteers?page=1" \
  -H "Authorization: Bearer $TOKEN"
```

## Impact Reports

### Create Impact Report

```bash
curl -X POST http://localhost:8000/api/campaigns/1/impact-reports \
  -H "Authorization: Bearer $TOKEN" \
  -H "Content-Type: application/json" \
  -d '{
    "title": "Q2 2025 Impact Report",
    "content": "We successfully taught 500 students...",
    "metrics": {
      "students_taught": 500,
      "hours_spent": 1200,
      "schools_visited": 5
    },
    "image_url": "https://example.com/report.jpg",
    "status": "published"
  }'
```

### Get Impact Report

```bash
curl -X GET http://localhost:8000/api/impact-reports/1 \
  -H "Authorization: Bearer $TOKEN"
```

This increments the view counter.

### Update Impact Report

```bash
curl -X PUT http://localhost:8000/api/impact-reports/1 \
  -H "Authorization: Bearer $TOKEN" \
  -H "Content-Type: application/json" \
  -d '{
    "title": "Q2 2025 Impact Report - Final",
    "status": "published"
  }'
```

### Get Campaign Reports

```bash
curl -X GET "http://localhost:8000/api/campaigns/1/impact-reports" \
  -H "Authorization: Bearer $TOKEN"
```

Returns only published reports.

## Certificates

### Get User Certificates

```bash
curl -X GET "http://localhost:8000/api/my-certificates?page=1" \
  -H "Authorization: Bearer $TOKEN"
```

### View Certificate

```bash
curl -X GET http://localhost:8000/api/certificates/1 \
  -H "Authorization: Bearer $TOKEN"
```

### Download Certificate

```bash
curl -X POST http://localhost:8000/api/certificates/1/download \
  -H "Authorization: Bearer $TOKEN"
```

Marks certificate as downloaded and returns file path.

## Testing with Postman

### Import Collection

1. Create new Postman collection
2. Add environment variable: `base_url = http://localhost:8000`
3. Add environment variable: `token = (leave empty, will be filled after login)`

### Login Endpoint

```
POST {{base_url}}/api/auth/login
Content-Type: application/json

{
  "email": "user@example.com",
  "password": "password"
}
```

In Tests tab:
```javascript
var jsonData = pm.response.json();
pm.environment.set("token", jsonData.token);
```

### Subsequent Requests

Use header: `Authorization: Bearer {{token}}`

## Error Responses

### 400 Bad Request - Validation Error

```json
{
  "message": "The given data was invalid.",
  "errors": {
    "email": ["The email field is required."],
    "amount": ["The amount must be at least 0.01"]
  }
}
```

### 401 Unauthorized

```json
{
  "message": "Unauthenticated."
}
```

### 403 Forbidden

```json
{
  "message": "This action is unauthorized."
}
```

### 404 Not Found

```json
{
  "message": "Not found"
}
```

### 422 Unprocessable Entity

```json
{
  "message": "The idempotency_key has already been taken.",
  "errors": {
    "idempotency_key": ["The idempotency_key has already been taken."]
  }
}
```

## Load Testing

### Simple Load Test with Apache Bench

```bash
# 100 requests, 10 concurrent
ab -n 100 -c 10 http://localhost:8000/api/campaigns

# With authentication header
ab -n 100 -c 10 -H "Authorization: Bearer $TOKEN" \
  http://localhost:8000/api/campaigns
```

### Using wrk

```bash
wrk -t4 -c100 -d30s http://localhost:8000/api/campaigns

# With script to add auth
wrk -t4 -c100 -d30s -s auth.lua http://localhost:8000/api/campaigns
```

## Queue Jobs Testing

### Monitor Queue Processing

```bash
# Watch logs for queue processing
tail -f storage/logs/laravel.log

# Check pending jobs
php artisan queue:failed

# Retry failed jobs
php artisan queue:retry all
```

## Database Checks

### Verify Data After Operations

```bash
# Connect to MySQL
mysql -u root charityhub

# Check donations table
SELECT * FROM donations ORDER BY created_at DESC LIMIT 5;

# Check audit logs
SELECT * FROM audit_logs ORDER BY created_at DESC LIMIT 10;

# Check certificates generated
SELECT * FROM certificates ORDER BY created_at DESC LIMIT 5;
```

## Troubleshooting

### Token Expired

Re-login with the registration or login endpoint to get a new token.

### 403 Forbidden on Update

Ensure you're the owner of the resource or an admin.

### Duplicate Donation Error

If getting "idempotency_key has already been taken", the donation was already processed. Use the same idempotency_key to retrieve the existing donation.

### Queue Jobs Not Processing

Check if queue is running:
```bash
ps aux | grep queue:listen
```

Check failed jobs:
```bash
php artisan queue:failed
```

View job details:
```bash
SELECT * FROM jobs;
```

## API Documentation Links

- Full schema: See DATABASE_SCHEMA.md
- Architecture: See TECHNICAL_DOCS.md
- Setup: See BACKEND_SETUP.md
