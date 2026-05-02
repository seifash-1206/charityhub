# CharityHub API Complete Reference

## Base URL
```
http://localhost:8000/api
```

## Authentication
All endpoints (except public) require Bearer token:
```
Authorization: Bearer {token}
```

---

## Authentication Endpoints

### Register
```
POST /auth/register
Content-Type: application/json

{
    "name": "John Doe",
    "email": "john@example.com",
    "password": "password123",
    "password_confirmation": "password123",
    "role": "donor"  // admin, donor, volunteer
}

Response: 201 Created
{
    "user": { ... },
    "token": "token_here"
}
```

### Login
```
POST /auth/login
Content-Type: application/json

{
    "email": "john@example.com",
    "password": "password123"
}

Response: 200 OK
{
    "user": { ... },
    "token": "token_here"
}
```

### Logout
```
POST /auth/logout
Authorization: Bearer {token}

Response: 200 OK
{
    "message": "Logged out successfully"
}
```

---

## Campaign Endpoints

### List Campaigns (Public)
```
GET /campaigns?page=1&per_page=12&status=active&sort=deadline
Authorization: Bearer {token}

Query Parameters:
- page (int): Default 1
- per_page (int): Default 12
- status (string): active, completed, cancelled
- sort (string): deadline, created_at, progress
- category (string): Health, Education, etc.

Response: 200 OK
{
    "data": [
        {
            "id": 1,
            "title": "Clean Water Initiative",
            "description": "...",
            "goal_amount": 50000,
            "current_amount": 32000,
            "progress_percentage": 64,
            "deadline": "2024-12-31",
            "status": "active",
            "slug": "clean-water-initiative",
            "featured_image": "/storage/campaigns/image.jpg",
            "latitude": 10.1234,
            "longitude": 20.5678,
            "location_name": "Cairo, Egypt",
            "donations_count": 128,
            "volunteers_count": 15,
            "created_at": "2024-01-01T00:00:00Z"
        }
    ],
    "pagination": {
        "total": 42,
        "per_page": 12,
        "current_page": 1,
        "last_page": 4
    }
}
```

### Get Campaign Detail
```
GET /campaigns/{id}
Authorization: Bearer {token}

Response: 200 OK
{
    "id": 1,
    "title": "Clean Water Initiative",
    "description": "...",
    "goal_amount": 50000,
    "current_amount": 32000,
    "progress_percentage": 64,
    "deadline": "2024-12-31",
    "status": "active",
    "slug": "clean-water-initiative",
    "featured_image": "/storage/campaigns/image.jpg",
    "latitude": 10.1234,
    "longitude": 20.5678,
    "location_name": "Cairo, Egypt",
    "donations": [ ... ],
    "volunteers": [ ... ],
    "impact_reports": [ ... ],
    "created_at": "2024-01-01T00:00:00Z"
}
```

### Create Campaign (Admin Only)
```
POST /campaigns
Authorization: Bearer {token}
Content-Type: application/json

{
    "title": "Clean Water Initiative",
    "description": "Provide clean water to villages in rural areas",
    "goal_amount": 50000,
    "deadline": "2024-12-31",
    "status": "active",
    "featured_image": "/path/to/image.jpg",
    "latitude": 10.1234,
    "longitude": 20.5678,
    "location_name": "Cairo, Egypt"
}

Response: 201 Created
{
    "id": 1,
    "title": "Clean Water Initiative",
    "slug": "clean-water-initiative",
    ...
}
```

### Update Campaign (Admin Only)
```
PUT /campaigns/{id}
Authorization: Bearer {token}
Content-Type: application/json

{
    "title": "Updated Title",
    "description": "Updated description",
    "goal_amount": 55000,
    "deadline": "2024-12-31",
    "status": "active"
}

Response: 200 OK
{
    "id": 1,
    "title": "Updated Title",
    ...
}
```

---

## Donation Endpoints

### Create Donation
```
POST /donations
Content-Type: application/json

{
    "campaign_id": 1,
    "amount": 100,
    "payment_method": "stripe",  // stripe, paymob
    "payment_intent_id": "pi_xxxxx",  // From Stripe
    "anonymous": false,
    "email": "donor@example.com",
    "idempotency_key": "unique-uuid-here"  // Prevent duplicates
}

Response: 201 Created
{
    "id": 1,
    "campaign_id": 1,
    "user_id": 1,
    "amount": 100,
    "status": "completed",
    "transaction_id": "ch_xxxxx",
    "payment_method": "stripe",
    "created_at": "2024-01-01T00:00:00Z"
}
```

### List Donations
```
GET /donations?page=1&status=completed
Authorization: Bearer {token}

Query Parameters:
- page (int): Default 1
- status (string): pending, completed, failed, refunded

Response: 200 OK
{
    "data": [ ... ],
    "pagination": { ... }
}
```

### Get Donation Detail
```
GET /donations/{id}
Authorization: Bearer {token}

Response: 200 OK
{
    "id": 1,
    "campaign_id": 1,
    "amount": 100,
    "status": "completed",
    "transaction_id": "ch_xxxxx",
    "payment_method": "stripe",
    "created_at": "2024-01-01T00:00:00Z"
}
```

### Get My Donations
```
GET /my-donations?page=1&campaign_id=1
Authorization: Bearer {token}

Query Parameters:
- page (int)
- campaign_id (int): Optional filter

Response: 200 OK
{
    "data": [ ... ],
    "pagination": { ... }
}
```

### Refund Donation
```
POST /donations/{id}/refund
Authorization: Bearer {token}
Content-Type: application/json

{
    "reason": "Donor requested refund"
}

Response: 200 OK
{
    "id": 1,
    "status": "refunded",
    "refund_transaction_id": "re_xxxxx",
    "message": "Refund processed successfully"
}
```

---

## Subscription Endpoints

### Create Subscription
```
POST /subscriptions
Content-Type: application/json

{
    "campaign_id": 1,
    "amount": 25,
    "frequency": "monthly",  // monthly, quarterly, yearly
    "payment_method": "stripe",
    "payment_intent_id": "pi_xxxxx",
    "email": "donor@example.com",
    "idempotency_key": "unique-uuid-here"
}

Response: 201 Created
{
    "id": 1,
    "campaign_id": 1,
    "amount": 25,
    "frequency": "monthly",
    "status": "active",
    "next_payment_date": "2024-02-01",
    "subscription_id": "sub_xxxxx",
    "created_at": "2024-01-01T00:00:00Z"
}
```

### List Subscriptions
```
GET /subscriptions?page=1&status=active
Authorization: Bearer {token}

Query Parameters:
- page (int)
- status (string): active, paused, cancelled

Response: 200 OK
{
    "data": [ ... ],
    "pagination": { ... }
}
```

### Pause Subscription
```
POST /subscriptions/{id}/pause
Authorization: Bearer {token}

Response: 200 OK
{
    "id": 1,
    "status": "paused",
    "message": "Subscription paused"
}
```

### Resume Subscription
```
POST /subscriptions/{id}/resume
Authorization: Bearer {token}

Response: 200 OK
{
    "id": 1,
    "status": "active",
    "message": "Subscription resumed"
}
```

### Cancel Subscription
```
POST /subscriptions/{id}/cancel
Authorization: Bearer {token}

Response: 200 OK
{
    "id": 1,
    "status": "cancelled",
    "message": "Subscription cancelled"
}
```

---

## Volunteer Endpoints

### Register as Volunteer
```
POST /volunteers
Authorization: Bearer {token}
Content-Type: application/json

{
    "campaign_id": 1,
    "phone": "+20123456789",
    "skills": "Teaching, Leadership",
    "availability": "Weekends",
    "experience_years": 3
}

Response: 201 Created
{
    "id": 1,
    "user_id": 1,
    "campaign_id": 1,
    "phone": "+20123456789",
    "skills": "Teaching, Leadership",
    "status": "active",
    "hours_completed": 0,
    "created_at": "2024-01-01T00:00:00Z"
}
```

### List Volunteers
```
GET /volunteers?campaign_id=1&page=1
Authorization: Bearer {token}

Query Parameters:
- campaign_id (int)
- page (int)

Response: 200 OK
{
    "data": [ ... ],
    "pagination": { ... }
}
```

### Schedule Volunteer
```
POST /volunteer-schedules
Authorization: Bearer {token}
Content-Type: application/json

{
    "volunteer_id": 1,
    "campaign_id": 1,
    "schedule_date": "2024-02-01",
    "hours": 4,
    "notes": "Helping at event"
}

Response: 201 Created
{
    "id": 1,
    "volunteer_id": 1,
    "campaign_id": 1,
    "schedule_date": "2024-02-01",
    "hours": 4,
    "status": "scheduled",
    "created_at": "2024-01-01T00:00:00Z"
}
```

### Get My Schedules
```
GET /my-volunteer-schedules?campaign_id=1
Authorization: Bearer {token}

Response: 200 OK
{
    "data": [
        {
            "id": 1,
            "campaign_id": 1,
            "schedule_date": "2024-02-01",
            "hours": 4,
            "status": "scheduled"
        }
    ]
}
```

---

## Certificate Endpoints

### Get My Certificates
```
GET /my-certificates?page=1&campaign_id=1
Authorization: Bearer {token}

Query Parameters:
- page (int)
- campaign_id (int): Optional filter

Response: 200 OK
{
    "data": [
        {
            "id": 1,
            "donation_id": 1,
            "amount": 100,
            "campaign_name": "Clean Water Initiative",
            "donor_name": "John Doe",
            "certificate_url": "/certificates/abc123.pdf",
            "generated_at": "2024-01-01T00:00:00Z"
        }
    ],
    "pagination": { ... }
}
```

### Download Certificate
```
GET /certificates/{id}/download
Authorization: Bearer {token}

Response: 200 OK (PDF file)
```

### Verify Certificate
```
GET /certificates/{code}/verify
(Public endpoint - no auth required)

Query Parameters:
- code (string): Certificate verification code

Response: 200 OK
{
    "valid": true,
    "donor_name": "John Doe",
    "amount": 100,
    "campaign_name": "Clean Water Initiative",
    "date": "2024-01-01"
}
```

---

## Webhook Endpoints

### Stripe Webhook
```
POST /webhooks/stripe
Content-Type: application/json
Stripe-Signature: t=timestamp,v1=signature

Body: Stripe event payload

Response: 200 OK
{
    "received": true
}

Events Handled:
- payment_intent.succeeded → Create donation
- payment_intent.payment_failed → Update donation status
- customer.subscription.updated → Update subscription
- customer.subscription.deleted → Cancel subscription
- charge.refunded → Process refund
```

### PayMob Webhook
```
POST /webhooks/paymob
Content-Type: application/json

Body:
{
    "type": "charge.success",
    "data": {
        "transaction_id": "...",
        "amount": 10000,
        "currency": "EGP"
    }
}

Response: 200 OK
{
    "received": true
}

Event Types:
- charge.success → Create donation
- charge.failed → Update donation status
- refund.success → Process refund
```

---

## Error Responses

### 400 Bad Request
```json
{
    "message": "Validation failed",
    "errors": {
        "email": ["The email field is required"],
        "amount": ["The amount must be at least 1"]
    }
}
```

### 401 Unauthorized
```json
{
    "message": "Unauthenticated"
}
```

### 403 Forbidden
```json
{
    "message": "This action is unauthorized"
}
```

### 404 Not Found
```json
{
    "message": "Resource not found"
}
```

### 422 Unprocessable Entity
```json
{
    "message": "Payment failed",
    "error": "card_declined"
}
```

### 429 Too Many Requests
```json
{
    "message": "Too many requests"
}
```

### 500 Server Error
```json
{
    "message": "Internal server error",
    "error": "Error details..."
}
```

---

## Rate Limiting

- **General API**: 60 requests per minute
- **Authentication**: 5 requests per minute
- **Webhooks**: No limit (signature verified)

Response headers:
```
X-RateLimit-Limit: 60
X-RateLimit-Remaining: 58
X-RateLimit-Reset: 1704124800
```

---

## Response Format

All responses are JSON:

### Success Response
```json
{
    "data": { /* resource */ },
    "message": "Operation successful"
}
```

### List Response
```json
{
    "data": [ /* array of resources */ ],
    "pagination": {
        "total": 100,
        "per_page": 20,
        "current_page": 1,
        "last_page": 5,
        "from": 1,
        "to": 20
    },
    "meta": {
        "path": "http://localhost:8000/api/campaigns",
        "per_page": 20
    }
}
```

---

## Request Headers

**Required:**
```
Content-Type: application/json
Authorization: Bearer {token}
```

**Optional:**
```
X-Request-ID: {unique-id}  # For tracing
Idempotency-Key: {uuid}    # For payment endpoints
```

---

## Testing Endpoints

### Create Test Donation
```bash
curl -X POST http://localhost:8000/api/donations \
  -H "Content-Type: application/json" \
  -H "Authorization: Bearer $TOKEN" \
  -d '{
    "campaign_id": 1,
    "amount": 100,
    "payment_method": "stripe",
    "payment_intent_id": "pi_test123",
    "email": "test@example.com",
    "idempotency_key": "unique-key-'$(date +%s)'"
  }'
```

### Get Campaign
```bash
curl http://localhost:8000/api/campaigns/1
```

### List Campaigns
```bash
curl http://localhost:8000/api/campaigns?status=active&page=1
```

---

## Implementation Notes

1. **Idempotency**: Always include idempotency_key for payment endpoints
2. **Pagination**: Default is 20 items per page
3. **Filtering**: Use query parameters for filters
4. **Sorting**: Default sort is by created_at DESC
5. **Timestamps**: All timestamps are ISO 8601 format
6. **Currency**: Amounts in base currency (cents for USD, fils for EGP)

---

## Support

For API issues:
1. Check error response message
2. Verify Authorization header
3. Check request format
4. Review logs: `storage/logs/laravel.log`
5. Verify webhook signatures

---

**API Version**: 1.0
**Last Updated**: 2024-01-15
**Status**: Production Ready
