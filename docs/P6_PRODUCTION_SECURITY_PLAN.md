# P6-01 — Production Hardening, PII Protection & Security Plan

Tài liệu kiểm tra bảo mật, bảo vệ dữ liệu khách (PII) và kế hoạch cấu hình production cho issue `#35` (`[P6-01]`, Đặc tả v2.0 `§11`, `AC10`, `AC11`, `AC17`).

## 1. Ma trận kiểm soát bảo mật đã triển khai

| Hạng mục | Cơ chế trong repo | Kiểm chứng |
| --- | --- | --- |
| **Auth & Owner MFA (AC17)** | Filament `AppAuthentication` bắt buộc MFA (`isRequired: true`) + `RequireOwnerMultiFactorAuthentication` trên toàn bộ admin & preview routes | `AdminPanelAccessTest`, `security:audit-production --strict` |
| **RBAC / Policy / IDOR (AC10)** | Policies riêng theo `AdminRole::Owner` vs `AdminRole::Editor`; signed URL cho preview draft; media private đi qua `MediaController` | `AdminPanelAccessTest`, `InquiryWorkflowTest`, `SiteContentAdminTest` |
| **Upload & XSS Sanitization (AC11)** | `StoreMedia` xác thực MIME thật (`finfo` + `getimagesizefromstring`), giới hạn 8MB / 12MP, re-encode WebP qua GD; `HtmlSanitizer` lọc script/event handlers trên rich text | `MediaAndTaxonomyTest`, `ArticleModuleTest` |
| **HTTP Security Headers** | `AddSecurityHeaders` trên `web` và `admin`: `X-Content-Type-Options: nosniff`, `X-Frame-Options: SAMEORIGIN`, `Referrer-Policy`, `Permissions-Policy`, `Content-Security-Policy`, `Strict-Transport-Security` (HTTPS/production), gỡ `X-Powered-By` | `ProductionHardeningAndSecurityTest` |
| **PII-Redacted Logging** | `ConfigurePiiRedaction` + `RedactPiiProcessor` gắn vào `single`, `daily`, `monthly`, `stderr`, `syslog`, `errorlog` — ẩn email, số điện thoại quốc tế/VN, `Bearer`/`Basic` token, và khóa nhạy cảm (`password`, `guest_email`, `guest_phone`, `token`, `secret`) | `ProductionHardeningAndSecurityTest` |
| **Custom Error Pages** | `resources/views/errors/{403,404,419,429,500,503}.blade.php` song ngữ EN/VI, `noindex, nofollow`, không truy vấn DB, không lộ stack trace | `ProductionHardeningAndSecurityTest` |
| **Public Root Hygiene** | DocumentRoot trỏ duy nhất vào `public/`; `ProductionSecurityAudit` kiểm tra không tồn tại `.env`, `.git`, `composer.json`, `phpinfo.php`, hoặc symlink `public/media` | `ProductionHardeningAndSecurityTest` |
| **Data Retention** | `php artisan data:prune-retention` chạy định kỳ `03:15` hàng ngày: xóa `notification_outbox` `sent` > 30 ngày / `failed` > 90 ngày; ẩn danh PII (`name`, `email`, `phone`, `message`) trên `inquiries` đã đóng (`confirmed`/`declined`/`cancelled`) > 365 ngày | `ProductionHardeningAndSecurityTest` |
| **Dependency Audit** | `npm audit --omit=dev` (0 vulnerabilities); chạy `composer audit --no-interaction` trong CI/staging trước mỗi release | CI / Staging release checklist |

## 2. Kế hoạch cấu hình `.env` cho Production (AC17)

```dotenv
APP_NAME="Vietnam Easy Rider"
APP_ENV=production
APP_DEBUG=false
APP_URL=https://vietnameasyrider.vn

LOG_CHANNEL=daily
LOG_DAILY_DAYS=14
LOG_LEVEL=warning

DB_CONNECTION=mysql
# DB_HOST / DB_DATABASE / DB_USERNAME / DB_PASSWORD quản lý trong secret vault trên host

SESSION_DRIVER=database
SESSION_LIFETIME=60
SESSION_ENCRYPT=true
SESSION_SECURE_COOKIE=true
SESSION_HTTP_ONLY=true
SESSION_SAME_SITE=lax

CACHE_STORE=file
QUEUE_CONNECTION=database

MAIL_MAILER=smtp
# MAIL_HOST / MAIL_PORT / MAIL_USERNAME / MAIL_PASSWORD cấu hình bằng tài khoản SMTP riêng
INQUIRY_NOTIFICATION_TO=<owner-official-email>

SEO_ALLOW_INDEXING=true
SEO_ENFORCE_CANONICAL_HOST=true
SECURITY_HSTS_MAX_AGE=31536000
SECURITY_CSP_ENABLED=true

RETENTION_OUTBOX_SENT_DAYS=30
RETENTION_OUTBOX_FAILED_DAYS=90
RETENTION_INQUIRY_ANONYMIZE_DAYS=365
```

> **Lưu ý Staging:** Giữ `SEO_ALLOW_INDEXING=false`, bật `STAGING_AUTH_USER` + `STAGING_AUTH_PASSWORD`, và trỏ `INQUIRY_NOTIFICATION_TO` về hộp thư test nội bộ.

## 3. Lệnh kiểm tra trên Staging & trước Go-Live

```bash
# 1. Kiểm tra hardening cấu hình, public root hygiene, PII log redaction & Owner MFA
php artisan security:audit-production --strict

# 2. Xem trước dữ liệu thuộc diện retention
php artisan data:prune-retention --dry-run

# 3. Kiểm tra lỗ hổng thư viện PHP & JS
composer audit --no-interaction
npm audit --omit=dev
```

## 4. Hạng mục cần Owner xác nhận trước khi đóng `#35`

- [ ] Chốt câu chữ cuối cùng của trang **Terms & Booking Policy** và **Privacy Policy / Consent** (trên staging).
- [ ] Hoàn tất kích hoạt **MFA (Authenticator App)** cho tài khoản `Owner` trên staging/production và lưu recovery codes an toàn.
- [ ] Chạy `php artisan security:audit-production --strict` trên staging đạt mã thoát `0` và lưu log xác nhận không chứa PII.
