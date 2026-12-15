# P4 Inquiry & Direct Contact Acceptance Checklist

This checklist supports `[P4-04]` (`#28`) and `[P4]` (`#24`) acceptance verification on staging with real SMTP and test fixtures (never real guest PII).

## 1. Direct Contact CTAs (`FR-I06`)
- [ ] In Filament **Site Settings → Contact & Social**, confirm official HTTPS URLs (`https://wa.me/<international-number>`, `https://zalo.me/<id>`), hotline (`+84 ...`), and contact email are saved; verify non-official hosts and query-bearing WhatsApp/Zalo URLs are rejected.
- [ ] Visit published **Tour detail**, **Motorbike Rental detail**, **Riding Lessons**, and **Contact** pages in both EN and VI:
  - WhatsApp link points to `https://wa.me/...` with a non-PII prefilled message containing only the service title and canonical public URL.
  - Zalo link points to official `https://zalo.me/...` with no query string.
  - Phone link uses normalized `tel:+...` and email link uses `mailto:` with non-PII subject.
  - No guest name, email, phone, or request query parameter is ever appended to external URLs.
- [ ] Open a draft Tour/Rental/Lesson private preview URL and confirm direct external contact CTAs are not rendered on preview pages.

## 2. End-to-End Four Inquiry Flows (`AC07–AC08`)
Run with synthetic fixture data (e.g. `Staging Test Rider`, `staging-test@example.com`, `+84 900 000 000`):
1. **General Contact (`/en/contact`):** Submit `service=general` → redirects with `inquiry_received` + `VER-YYYYMMDD-XXXXXX` reference; saved with `service=general`.
2. **Tour (`/en/tours/{slug}` → Contact):** Click tour CTA (`service=tours&tour-id={id}`), submit → saved with `service=tours`, `tour_id`, and DB snapshot title/price.
3. **Motorbike Rental (`/vi/thue-xe/{slug}` → Liên hệ):**
   - First verify invalid rental dates are rejected without saving: past `start_date`, `end_date < start_date`, `end_date` without `start_date`, and malformed date strings.
   - Then submit valid `start_date` and `end_date` → saved with `service=hire`, `rental_id`, and DB snapshot title/price.
4. **Riding Lessons (`/vi/day-lai-xe` → Liên hệ):** Click lessons CTA (`service=lessons`), submit → saved with `service=lessons` and published `LessonService` DB snapshot.

## 3. Real Staging SMTP & Bounded Cron Retry (`AC08`)
- [ ] Run `php artisan notifications:demo-mail <staging-mailbox> --locale=en` and `--locale=vi`; confirm `From`, `[STAGING]` subject, `SPF=pass`, `DKIM=pass`, `DMARC=pass`, and zero rows added to `inquiries`/`notification_outbox`.
- [ ] Temporarily invalidate `MAIL_PASSWORD`, submit a fixture inquiry, run `php artisan schedule:run` (or wait for cron):
  - Inquiry appears immediately in `/admin/inquiries`.
  - Outbox records sanitized `SMTP_AUTH_FAILED` and exponential backoff (`60s`, `300s`, `900s`), stopping at `failed` after `OUTBOX_MAX_ATTEMPTS`.
- [ ] Restore valid `MAIL_PASSWORD`, click **Retry failed notifications** in `/admin/inquiries/{id}` as Owner, wait for the next cron tick, and confirm outbox transitions to `sent` and emails arrive in the staging mailbox.

## 4. Inbox RBAC & Audit Privacy (`AC09–AC10`)
- [ ] As **Editor**, verify `/admin/inquiries` and `/admin/inquiries/{id}` return `403 Forbidden`.
- [ ] As **Owner**, filter `/admin/inquiries` by `service`, `status`, date range, and `Delivery failed`; transition status (`new` → `contacted` → `confirmed`, then `reopen` with mandatory reason), add an internal note, and confirm `audit_logs.safe_changes` contains only reference/state metadata with zero guest PII.

## 5. Post-Test Cleanup
- [ ] Remove synthetic staging test inquiries and verify no test fixtures remain before production cutover.
