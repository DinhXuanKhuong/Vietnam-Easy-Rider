# SMTP, Notification Outbox & Bounded Cron Runbook

This runbook covers the staging and production setup for `[P4-03]` (`#27`): outbound inquiry notifications, bounded cron worker, SMTP quota verification, and DNS alignment (SPF/DKIM/DMARC).

## 1. Environment Variables

Configure SMTP credentials exclusively via server `.env` (never in public `SiteSettings` or Git):

```dotenv
QUEUE_CONNECTION=database
DB_QUEUE_RETRY_AFTER=90

MAIL_MAILER=smtp
MAIL_SCHEME=smtps
MAIL_HOST=smtp.example-provider.com
MAIL_PORT=465
MAIL_USERNAME=your-smtp-user
MAIL_PASSWORD=your-smtp-password
MAIL_FROM_ADDRESS="no-reply@vietnameasyrider.example"
MAIL_FROM_NAME="Vietnam Easy Rider"

# Comma-separated owner inbox recipients (falls back to Site Settings contact email, then active Owner accounts)
INQUIRY_NOTIFICATION_TO="owner@vietnameasyrider.example"
# Optional verified From address for internal notifications only
INQUIRY_NOTIFICATION_FROM="notifications@vietnameasyrider.example"

# Outbox retry & bounded worker tuning
OUTBOX_MAX_ATTEMPTS=4
OUTBOX_BATCH_SIZE=25
OUTBOX_STALE_SECONDS=300
OUTBOX_WORKER_MAX_TIME=40
OUTBOX_WORKER_TIMEOUT=25
OUTBOX_WORKER_TRIES=3
```

Rules:
- `DB_QUEUE_RETRY_AFTER` (`90s`) must always be greater than `OUTBOX_WORKER_TIMEOUT` (`25s`).
- `AdminNewInquiryMail` uses a valid `INQUIRY_NOTIFICATION_FROM` or falls back to `MAIL_FROM_ADDRESS`. Use addresses on the same domain verified with the SMTP provider. The internal notification uses `MAIL_FROM_ADDRESS` as its business reply address when the domains match, and links to the validated guest address in the message body. Guest acknowledgments continue to use `MAIL_FROM_ADDRESS` with the configured business reply address.
- Error codes stored in `notification_outbox.last_error_code` and application logs are sanitized enum codes (e.g. `SMTP_AUTH_FAILED`, `SMTP_TIMEOUT`, `SMTP_RATE_LIMITED`) and never contain guest PII or SMTP credentials.

## 2. Cron Entry (Shared Host Safe)

Register a single scheduler cron entry using absolute PHP CLI and app paths (no long-running daemon required, no `runInBackground` dependency):

```cron
* * * * * /usr/bin/php /path/to/current/artisan schedule:run >> /path/to/private/scheduler.log 2>&1
```

If the host restricts cron frequency to 5 minutes, use `*/5 * * * *` (inquiries still appear immediately in the Filament admin inbox; outbound emails deliver on the next tick). Rotate `/path/to/private/scheduler.log` via logrotate or host retention.

Scheduled commands declared in `routes/console.php`:
1. `notifications:dispatch-outbox` — every minute, `withoutOverlapping(5)` (+ internal cache lock). Recovers stale `processing` rows older than `OUTBOX_STALE_SECONDS`, claims due `pending` rows in a transaction, and dispatches `SendInquiryNotificationJob` after commit.
2. `queue:work --stop-when-empty --max-time=40 --tries=3 --timeout=25` — every minute, `withoutOverlapping(5)`.

## 3. Staging Verification Checklist

Run these checks over SSH/terminal on staging (never via public HTTP):

1. Verify scheduler registration:
   ```bash
   php artisan schedule:list
   ```
2. Send environment-tagged synthetic demo emails (EN and VI) to a staging test mailbox without polluting `inquiries` or `notification_outbox`:
   ```bash
   php artisan notifications:demo-mail staging-inbox@example.com --locale=en
   php artisan notifications:demo-mail staging-inbox@example.com --locale=vi
   ```
3. Inspect received headers in the staging mailbox:
   - `From` matches `MAIL_FROM_ADDRESS` and authorized sending domain.
   - `SPF=pass`, `DKIM=pass`, `DMARC=pass`.
   - Subject clearly carries `[STAGING]` so staging tests are distinguishable from production.
4. Confirm provider daily/hourly SMTP quota covers expected inquiry volume (2 emails per inquiry with email: admin + guest acknowledgement).
5. Simulate SMTP failure recovery:
   - Submit a test inquiry while `MAIL_PASSWORD` is intentionally invalid → confirm inquiry appears immediately in `/admin/inquiries`, outbox retries with exponential backoff (`60s`, `300s`, `900s`) and records `SMTP_AUTH_FAILED`, then transitions to `failed` after `OUTBOX_MAX_ATTEMPTS`.
   - Restore valid `MAIL_PASSWORD`, open `/admin/inquiries/{id}` as Owner, click **Retry failed notifications**, and verify the next cron tick marks outbox entries `sent`.
   - Clean up the test inquiry afterward.
