# Checkout Idempotency Validation

Use this checklist in staging before production rollout.

## 1) Client + Webhook race test

1. Create one Razorpay order from app checkout.
2. Trigger `/api/razorpay/payments/verify` once from client.
3. Replay the same `order.paid` webhook payload 3-5 times.
4. Confirm:
   - only one `orders` record exists for the payment id,
   - only one `VerifyRazorpayPayment` job runs end-to-end,
   - duplicate webhooks are logged as ignored.

## 2) Concurrent verify calls test

1. Send 5 concurrent requests to `/api/razorpay/payments/verify` with identical payload.
2. Confirm:
   - only one job is accepted (unique queue key),
   - transaction moves through `created -> processing -> captured`,
   - no duplicate order is created.

## 3) Retry safety test

1. Force an exception after Zeoniq submit and before transaction status update to `captured`.
2. Allow queue retry.
3. Confirm:
   - retried execution reuses the same payment-bound order,
   - no second Zeoniq/local order row is created,
   - final transaction reaches `captured` or explicit `failed`.

## 4) Monitoring and anomaly query

Run:

`php artisan orders:detect-duplicates`

Expected:
- no duplicates by `orders.razorpay_ref_id`,
- no duplicates by `transactions.order_response_id`,
- no duplicates by `transactions.payment_response_id`.
