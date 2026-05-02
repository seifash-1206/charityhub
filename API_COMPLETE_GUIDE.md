# Complete API Testing Guide

## Authentication

### Register
```bash
POST /api/auth/register
{
  "name": "John Donor",
  "email": "donor@example.com",
  "password": "password123",
  "password_confirmation": "password123"
}
```

### Login
```bash
POST /api/auth/login
{
  "email": "donor@example.com",
  "password": "password123"
}
```

Response includes `token` for subsequent requests.

### Logout
```bash
POST /api/auth/logout
Authorization: Bearer {token}
```

## Campaigns

### List All Campaigns
```bash
GET /api/campaigns
Authorization: Bearer {token}
```

### Get Campaign Detail
```bash
GET /api/campaigns/{id}
Authorization: Bearer {token}
```

### Create Campaign (Admin Only)
```bash
POST /api/campaigns
Authorization: Bearer {token}
{
  "title": "Clean Water Initiative",
  "description": "Providing clean water to rural communities",
  "goal_amount": 50000,
  "current_amount": 0,
  "deadline": "2024-12-31",
  "status": "active"
}
```

### Update Campaign
```bash
PUT /api/campaigns/{id}
Authorization: Bearer {token}
{
  "title": "Updated title",
  "goal_amount": 60000
}
```

## Donations

### Create Donation (One-Time)
```bash
POST /api/donations
Authorization: Bearer {token}
{
  "campaign_id": 1,
  "amount": 500,
  "currency": "USD",
  "payment_method": "credit_card",
  "idempotency_key": "550e8400-e29b-41d4-a716-446655440000",
  "notes": "Great cause!"
}
```

### List My Donations
```bash
GET /api/my-donations
Authorization: Bearer {token}
```

### Get Donation Detail
```bash
GET /api/donations/{id}
Authorization: Bearer {token}
```

### Refund Donation
```bash
POST /api/donations/{id}/refund
Authorization: Bearer {token}
```

## Subscriptions

### Create Recurring Donation
```bash
POST /api/subscriptions
Authorization: Bearer {token}
{
  "campaign_id": 1,
  "amount": 100,
  "currency": "USD",
  "frequency": "monthly",
  "payment_method": "credit_card"
}
```

Response includes `subscription_id` for future references.

### List My Subscriptions
```bash
GET /api/subscriptions
Authorization: Bearer {token}
```

### Pause Subscription
```bash
POST /api/subscriptions/{id}/pause
Authorization: Bearer {token}
```

### Resume Subscription
```bash
POST /api/subscriptions/{id}/resume
Authorization: Bearer {token}
```

### Cancel Subscription
```bash
POST /api/subscriptions/{id}/cancel
Authorization: Bearer {token}
```

## Volunteering

### Register as Volunteer
```bash
POST /api/campaigns/{campaign_id}/volunteer
Authorization: Bearer {token}
{
  "skills": "Data analysis, Excel",
  "availability": "Weekends"
}
```

### Schedule Volunteer Work
```bash
POST /api/campaigns/{campaign_id}/schedule-work
Authorization: Bearer {token}
{
  "date": "2024-06-15",
  "hours": 4,
  "description": "Data entry"
}
```

### Complete Volunteer Work
```bash
POST /api/volunteer-schedules/{id}/complete
Authorization: Bearer {token}
```

### List My Volunteering
```bash
GET /api/my-volunteering
Authorization: Bearer {token}
```

### Get Campaign Volunteers
```bash
GET /api/campaigns/{campaign_id}/volunteers
Authorization: Bearer {token}
```

## Certificates

### List My Certificates
```bash
GET /api/my-certificates
Authorization: Bearer {token}
```

### Get Certificate Detail
```bash
GET /api/certificates/{id}
Authorization: Bearer {token}
```

### Download Certificate PDF
```bash
POST /api/certificates/{id}/download
Authorization: Bearer {token}
```

Response: PDF file with certificate.

## Impact Reports

### Create Impact Report
```bash
POST /api/campaigns/{campaign_id}/impact-reports
Authorization: Bearer {token}
{
  "title": "Q2 Impact Report",
  "description": "Detailed impact metrics and stories",
  "metrics": {
    "beneficiaries": 500,
    "impact_level": "high"
  }
}
```

### Get Impact Report
```bash
GET /api/impact-reports/{id}
Authorization: Bearer {token}
```

### Update Impact Report
```bash
PUT /api/impact-reports/{id}
Authorization: Bearer {token}
{
  "title": "Updated title",
  "description": "Updated description"
}
```

### List Campaign Impact Reports
```bash
GET /api/campaigns/{campaign_id}/impact-reports
Authorization: Bearer {token}
```

## Webhooks (Public - No Auth)

### Stripe Webhook
```bash
POST /api/webhooks/stripe
Header: Stripe-Signature: t=timestamp,v1=signature
Payload: Stripe event JSON
```

### PayMob Webhook
```bash
POST /api/webhooks/paymob
Header: X-HMAC-SHA256: signature
Payload: PayMob event JSON
```

## Error Responses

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
  "message": "Resource not found."
}
```

### 422 Validation Error
```json
{
  "message": "The given data was invalid.",
  "errors": {
    "amount": ["The amount field is required."]
  }
}
```

### 500 Server Error
```json
{
  "message": "Server error occurred."
}
```

## Testing Idempotency

Same idempotency key returns same donation:
```bash
# First request
POST /api/donations
Header: Idempotency-Key: unique-uuid
Response: Donation created with ID 123

# Second request (same key)
POST /api/donations
Header: Idempotency-Key: unique-uuid
Response: Donation 123 returned (not duplicated)
```

## Audit Log Queries

Check financial transactions:
```sql
SELECT * FROM audit_logs 
WHERE action LIKE 'DONATION_%'
ORDER BY created_at DESC
LIMIT 20;
```

Check all user actions:
```sql
SELECT * FROM audit_logs 
WHERE user_id = {user_id}
ORDER BY created_at DESC;
```
