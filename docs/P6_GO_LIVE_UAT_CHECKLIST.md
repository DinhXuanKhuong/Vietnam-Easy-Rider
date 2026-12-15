# P6 — Checklist UAT Staging (`#37`) & Phát Hành v1.0 (`#38`)

Danh sách kiểm tra cuối cùng dành cho Owner khi triển khai lên **Staging** (`#37`) và chuyển sang **Production v1.0** (`#38`).

## 1. Staging UAT Gate (`#37` / `[P6-03a]`)

- [ ] Deploy release artifact từ `.github/workflows/release-artifact.yml` lên staging bằng `scripts/ops/deploy-release.sh`.
- [ ] Xác minh staging có HTTP Basic Auth (`STAGING_AUTH_USER`/`STAGING_AUTH_PASSWORD`) và `SEO_ALLOW_INDEXING=false` (`X-Robots-Tag: noindex, nofollow`).
- [ ] Đăng nhập `/admin` bằng tài khoản `Owner`, kích hoạt **MFA** và lưu Recovery Codes.
- [ ] Hoàn tất duyệt & bấm **Publish** các nội dung thật theo `docs/P5_APPROVED_CONTENT_CHECKLIST.md`; chạy `php artisan content:audit-launch --strict` đạt exit code `0`.
- [ ] Chạy thử luồng khách thực tế trên cả Mobile (320–390px) và Desktop (1440px):
  - Duyệt `/en/` ↔ `/vi/`, danh sách tour, chi tiết tour, thuê xe, dạy lái, bài viết, FAQ.
  - Gửi 1 yêu cầu tư vấn test, nhận mã `VER-*`, xác nhận nhận email qua SMTP thật và xử lý trạng thái trong `/admin/inquiries`.
- [ ] Chạy diễn tập rollback (`scripts/ops/rollback-release.sh`) và restore backup (`scripts/ops/backup-offhost.sh` → `scripts/ops/restore-backup.sh`), ghi lại **RPO / RTO** thực tế vào `#36`.
- [ ] Chạy `php artisan security:audit-production --strict` và `php artisan ops:smoke-check` đều đạt exit code `0`.

## 2. Production v1.0 Go-Live Gate (`#38` / `[P6-03]`)

- [ ] Gắn tag release `v1.0.0` từ nhánh `main` sau khi Owner phê duyệt UAT trên staging.
- [ ] Trỏ DNS, bật HTTPS + auto-renew SSL, xác minh `APP_ENV=production`, `APP_DEBUG=false`, `SESSION_SECURE_COOKIE=true`, `SEO_ALLOW_INDEXING=true`, `SEO_ENFORCE_CANONICAL_HOST=true`.
- [ ] Thiết lập đầy đủ cron:
  - `* * * * * php /var/www/vietnam-easy-rider/current/artisan schedule:run >> /dev/null 2>&1`
  - `30 2 * * *` cron backup mã hóa off-host (`scripts/ops/backup-offhost.sh`).
- [ ] Chạy HTTP smoke production:
  - `/` → 302 `/en/`, `/en/` & `/vi/` → 200 (không còn `noindex`).
  - `/robots.txt` cho phép crawl + trỏ đúng `Sitemap: https://<domain>/sitemap.xml`.
  - `/sitemap.xml` trả về 200 chỉ gồm các URL đã publish.
  - `/admin` trả về `X-Robots-Tag: noindex, nofollow` và security headers đầy đủ.
- [ ] Nộp `sitemap.xml` vào Google Search Console và hoàn tất bàn giao theo `docs/MAINTENANCE_AND_HANDOVER.md`.
