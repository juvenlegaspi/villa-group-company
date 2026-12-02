# Reservation acknowledgement email

Implemented in the Villa system, which receives website reservations. New requests create one encrypted email outbox record per reservation, in the same database transaction. Repeated submissions do not create duplicate emails. Existing reservations are not emailed retroactively.

The message contains the reference, property, room, requested move-in, duration, occupants and a link to https://haruhayspace.com/track. It explicitly says the request is pending approval and payment must wait for official instructions. The private tracking code continues through the existing website/SMS flow and is not stored in the email payload.

## Deploy to Villa testing, then Villa live

After deploying the code, run in the corresponding Villa project root:

```bash
php artisan migrate --path=database/migrations/2026_12_02_000001_create_haruhay_reservation_emails.php --force
php artisan config:clear
php artisan view:clear
```

Use the existing real mail transport settings on Villa. `MAIL_MAILER=log` or `array` will not deliver messages and is deliberately blocked. Optional settings:

```dotenv
HARUHAY_RESERVATION_EMAIL_ENABLED=true
HARUHAY_WEBSITE_URL=https://haruhayspace.com
```

The existing Villa `schedule:run` cron processes `haruhay:send-reservation-emails` every minute. No new cron is needed if it is already running. The command can also be run manually; it processes pending real emails, so use an intended test applicant email when verifying.

No website build ZIP or frontend database changes are needed. The website's own `MAIL_MAILER` setting does not control this backend delivery.

## Delivery results

Inspect `haruhay_reservation_emails` for Pending, Processing, Submitted, Blocked, or NeedsReview. Submitted means accepted by the provider, not guaranteed inbox delivery. Blocked means configuration or address needs attention. NeedsReview means acceptance is uncertain; check provider records before resetting/retrying to avoid duplicates. Provider failures occur outside the reservation transaction and do not undo the reservation.
