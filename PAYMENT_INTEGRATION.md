# Payment Integration Guide

## Overview
CharityHub supports multiple payment providers through a unified PaymentServiceInterface. Current drivers: Stripe and PayMob.

## Configuration

### Environment Variables
```bash
PAYMENT_DRIVER=stripe  # or paymob
STRIPE_PUBLIC_KEY=pk_test_...
STRIPE_SECRET_KEY=sk_test_...
STRIPE_WEBHOOK_SECRET=whsec_...

PAYMOB_API_KEY=...
PAYMOB_INTEGRATION_ID=...
PAYMOB_HMAC_SECRET=...
PAYMOB_IFRAME_ID=...
```

## Payment Flow

### 1. One-Time Donation
```bash
POST /api/donations
{
  "campaign_id": 1,
  "amount": 100,
  "currency": "USD",
  "payment_method": "credit_card",
  "idempotency_key": "uuid-here"
}
```

### 2. Recurring Subscription
```bash
POST /api/subscriptions
{
  "campaign_id": 1,
  "amount": 50,
  "currency": "USD",
  "frequency": "monthly",
  "payment_method": "credit_card"
}
```

## Event Flow

When donation succeeds:
1. **DonationReceived** event dispatched
2. **GenerateCertificatePDF** job queued
3. **SendDonationConfirmationEmail** job queued
4. **UpdateCampaignLedger** job queued
5. **AuditLog** entry created

## Webhook Handling

### Stripe Webhooks
- `payment_intent.succeeded` - Mark donation as completed
- `payment_intent.payment_failed` - Mark donation as failed
- `customer.subscription.created` - Create subscription record
- `customer.subscription.updated` - Update subscription status
- `charge.refunded` - Mark donation as refunded

**Verification**: HMAC-SHA256 signature on Stripe-Signature header

### PayMob Webhooks
- `transaction_processed` - Similar to Stripe payment success
- `subscription_renew` - Auto-renew recurring donations
- `subscription_cancel` - Handle cancellation

**Verification**: HMAC signature on X-HMAC-SHA256 header

## Idempotency

All payment endpoints support idempotency keys:
```bash
POST /api/donations
Header: Idempotency-Key: unique-uuid
```

## Certificate Generation

- PDF certificates auto-generated after successful payment
- Includes QR code for verification
- Stored in `storage/app/certificates/`
- Email with download link sent to donor

## Error Handling

All payment operations logged in `audit_logs` table:
```sql
SELECT * FROM audit_logs 
WHERE action LIKE 'DONATION%' 
ORDER BY created_at DESC;
```

## Testing Payment Webhooks

Use ngrok to tunnel webhooks locally:
```bash
ngrok http 8000
# Update webhook URLs in Stripe/PayMob dashboard
```

Test with curl:
```bash
curl -X POST http://localhost:8000/api/webhooks/stripe \
  -H "Stripe-Signature: t=...,v1=..." \
  -d @payload.json
```
