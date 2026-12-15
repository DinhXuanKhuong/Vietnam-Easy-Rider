# Bàn Giao Quyền Vận Hành & Lịch Bảo Trì — Vietnam Easy Rider

Tài liệu bàn giao cuối dự án và lịch bảo trì định kỳ cho Issue `#39` (`[P6-04]`, Đặc tả v2.0 `§18`).

---

## 1. Danh mục Bàn giao Quyền & Secrets An toàn

> **Nguyên tắc bảo mật:** Không gửi mật khẩu, `APP_KEY`, khóa SSH, SMTP password hoặc `backup.key` qua chat/email thô. Bàn giao qua **Password Manager** (1Password / Bitwarden) hoặc tạo mới trực tiếp cùng Owner, sau đó **đổi mật khẩu và bật MFA ngay** sau khi nhận quyền.

| Hạng mục | Quyền bàn giao cho Owner | Yêu cầu bảo mật | Trạng thái |
| --- | --- | --- | --- |
| **GitHub Repository** | Owner / Admin repo `DinhXuanKhuong/Vietnam-Easy-Rider` | Bật 2FA GitHub, giữ branch protection `dev`/`main` | [ ] Đã bàn giao |
| **Domain & DNS** | Tài khoản quản lý tên miền chính thức | Bật 2FA & khóa chuyển nhượng tên miền (Registrar Lock) | [ ] Đã bàn giao |
| **Hosting / VPS & SSH** | Tài khoản quản trị host + SSH key riêng của Owner | Tắt đăng nhập mật khẩu SSH, DocumentRoot trỏ `current/public` | [ ] Đã bàn giao |
| **Database (MySQL 8.4)** | Tài khoản DB ứng dụng riêng (least privilege) trong `shared/.env` | `chmod 600 shared/.env`, không dùng user `root` cho app | [ ] Đã bàn giao |
| **Admin Panel (`/admin`)** | Tài khoản `Owner` (`AdminRole::Owner`) | Đã bật MFA Authenticator App + lưu Recovery Codes | [ ] Đã bàn giao |
| **SMTP / Email gửi đi** | Tài khoản SMTP riêng + SPF/DKIM/DMARC trên DNS | Kiểm tra gửi thử bằng `php artisan notifications:demo-mail` | [ ] Đã bàn giao |
| **Off-Host Backup & Key** | Quyền truy cập kho backup Cloudflare R2 + khóa giải mã lưu riêng | Lưu bản sao `backup.key` trong Password Manager của Owner | [ ] Đã bàn giao |
| **Google Search Console** | Quyền Owner property cho domain chính thức | Nộp `https://<domain>/sitemap.xml` sau khi bật `SEO_ALLOW_INDEXING=true` | [ ] Đã bàn giao |

---

## 2. Lịch Bảo trì Định kỳ (Tuần / Tháng / Quý)

### Hàng ngày — Người phụ trách: **Owner**
- [ ] Kiểm tra `/admin/inquiries` và hộp thư `INQUIRY_NOTIFICATION_TO`; phản hồi yêu cầu mới trong vòng **24 giờ**.
- [ ] Kiểm tra không có yêu cầu nào bị đánh dấu lỗi gửi email (`Delivery Failure`).

### Hàng tuần — Người chịu trách nhiệm: **Owner**
- [ ] Kiểm tra nhật ký ứng dụng `storage/logs/laravel-*.log` (đã tự động ẩn PII) xem có lỗi 500 hoặc lỗi SMTP lặp lại không.
- [ ] Xác nhận cron chạy đều (`notifications:dispatch-outbox`, `queue:work`, `data:prune-retention`, và cron backup production **09:45 giờ Việt Nam**).
- [ ] Rà Google Search Console: kiểm tra lỗi 404 đột biến, trạng thái index `sitemap.xml` và các trang EN/VI mới đăng.

### Hàng tháng — Người chịu trách nhiệm: **Owner** (có thể nhờ kỹ thuật thực hiện)
- [ ] Kiểm tra dung lượng đĩa trống (host + DB + `shared/storage/app/media`), đảm bảo còn trống ≥ 25%.
- [ ] Chạy kiểm tra sức khỏe & bảo mật:
  ```bash
  php artisan ops:smoke-check
  php artisan security:audit-production --strict
  php artisan content:audit-launch
  ```
- [ ] Chạy kiểm tra lỗ hổng thư viện và lên lịch cập nhật bản vá bảo mật:
  ```bash
  composer audit --locked
  npm audit --omit=dev
  ```
- [ ] Xác minh kho backup off-host có đủ bản sao lưu mã hóa mới nhất trong 24 giờ qua (đảm bảo **RPO ≤ 24h**).

### Hàng quý (3 tháng/lần) — Người chịu trách nhiệm: **Owner** (có thể nhờ kỹ thuật thực hiện)
- [ ] Diễn tập **Restore Drill** trên môi trường khôi phục cách ly bằng `scripts/ops/restore-backup.sh` từ bản backup off-host mới nhất; ghi lại **RTO** thực tế (mục tiêu **≤ 4 giờ**).
- [ ] Chạy `php artisan data:prune-retention --dry-run` để kiểm tra chính sách ẩn danh PII các inquiry đã đóng > 365 ngày.
- [ ] Rà soát danh sách tài khoản `/admin` (`Owner`/`Editor`) và thu hồi ngay tài khoản của người không còn làm việc.

---

## 3. Bảng Theo Dõi Thời Hạn Gia Hạn (Renewal Tracker)

> Thiết lập nhắc lịch trước **30 ngày** và **7 ngày** trước ngày hết hạn cho mọi hạng mục dưới đây.

| Dịch vụ | Nhà cung cấp | Chu kỳ gia hạn | Ngày hết hạn | Người chịu trách nhiệm | Ghi chú |
| --- | --- | --- | --- | --- | --- |
| Tên miền chính (`bmteasyrider.com`) | Cloudflare Registrar | Hàng năm | 10/11/2027, đã kiểm tra trong Cloudflare Registrar | Owner | Kiểm tra Auto Renew và phương thức thanh toán tại Cloudflare |
| Hosting production và staging | Hostinger Premium Web Hosting | Theo gói Hostinger | 19/12/2026, ngày tự động gia hạn trong hPanel | Owner | Subscription hiển thị nhãn `vietnameasyrider.net`. Kiểm tra quota CPU/RAM/Disk |
| Chứng chỉ SSL/TLS | Cloudflare và Hostinger | Tự gia hạn theo cấu hình nhà cung cấp | Kiểm tra trong dashboard | Owner | Kiểm tra HTTPS trên production và staging |
| Email nhận booking | Hostinger Free Business Email | Đi cùng gói hosting | 02/01/2027, ngày hết hạn hiển thị trong mục Email | Owner | hPanel hiển thị tự động gia hạn đang bật cho `@bmteasyrider.com` |
| SMTP gửi thông báo | Resend | Theo gói tài khoản | Chờ Owner xác nhận trong Billing của Resend | Owner | Dashboard chuyển đến trang đăng nhập trong đợt kiểm tra 15/12/2026 |
| Kho backup off-host | Cloudflare R2 | Theo mức sử dụng | Kiểm tra Billing của Cloudflare | Owner | Kiểm tra dung lượng, lifecycle và bản sao mới nhất |

Đối chiếu ngày 15/12/2026 trong [Hostinger Billing](https://hpanel.hostinger.com/billing/subscriptions), [Hostinger Email](https://hpanel.hostinger.com/emails) và Cloudflare Registrar. Quyền quản lý tên miền và mở kho R2 đã được kiểm tra từ phiên Owner. [Issue #36](https://github.com/DinhXuanKhuong/Vietnam-Easy-Rider/issues/36#issuecomment-7721648623) ghi kết quả xác minh backup theo lịch, kiểm tra checksum, giải mã và diễn tập khôi phục.

Khi bàn giao, Owner xác nhận có thể tự đăng nhập GitHub, Cloudflare, Hostinger, hộp thư booking, Resend, Search Console và trang quản trị. Đối chiếu quyền truy cập kho R2 và bản sao khóa giải mã bằng trình quản lý mật khẩu. Ghi ngày kiểm tra, ngày gia hạn còn thiếu và kết quả trong [Issue #39](https://github.com/DinhXuanKhuong/Vietnam-Easy-Rider/issues/39), chỉ ghi thông tin vận hành cần thiết.

---

## 4. Bảng Tra Cứu Lệnh Artisan Vận Hành

| Lệnh | Mục đích |
| --- | --- |
| `php artisan site:create-admin --role=owner\|editor` | Tạo tài khoản quản trị mới |
| `php artisan content:purge-fixtures [--dry-run]` | Dọn sạch dữ liệu mẫu local trước khi nạp nội dung thật |
| `php artisan content:load-approved` | Nạp nội dung đã được Owner duyệt & bản nháp có cấu trúc (idempotent) |
| `php artisan content:audit-launch [--strict]` | Kiểm tra rò rỉ fixture, tính song ngữ, media & SEO meta |
| `php artisan security:audit-production [--strict]` | Kiểm tra hardening production, public root, PII logging & Owner MFA |
| `php artisan ops:smoke-check [--json]` | Kiểm tra sức khỏe DB, migration, cache & media sau deploy/restore |
| `php artisan notifications:dispatch-outbox` | Đẩy các email thông báo chờ gửi trong bảng `notification_outbox` |
| `php artisan notifications:demo-mail <email>` | Kiểm tra cấu hình SMTP thực tế trên staging/production |
| `php artisan data:prune-retention [--dry-run]` | Dọn outbox quá hạn & ẩn danh PII trên inquiry đã đóng > 365 ngày |
