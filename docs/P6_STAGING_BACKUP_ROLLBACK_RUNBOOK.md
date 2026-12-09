# P6-02 — Staging Deploy, Release Artifact, Encrypted Backup & Rollback Runbook

Tài liệu vận hành và diễn tập cho issue `#36` (`[P6-02]`, Đặc tả v2.0 `§13`, `AC15`).

## 1. Mục tiêu RPO / RTO & Kiến trúc triển khai

| Chỉ tiêu | Mục tiêu (§13 / AC15) | Cơ chế đảm bảo |
| --- | --- | --- |
| **RPO** (Recovery Point Objective) | **≤ 24 giờ** | Cron chạy `scripts/ops/backup-offhost.sh` hàng ngày (`02:30` UTC+7) + đồng bộ off-host ngay sau khi mã hóa AES-256-CBC |
| **RTO** (Recovery Time Objective) | **≤ 4 giờ** | Artifact build sẵn từ CI (`release-artifact.yml`) + giải mã & phục hồi tự động qua `scripts/ops/restore-backup.sh` + `php artisan ops:smoke-check` |
| **Rollback code** | **< 2 phút** | Chuyển symlink `current` nguyên tử (`ln -sfn`) về bản phát hành trước bằng `scripts/ops/rollback-release.sh` |

### Cấu trúc thư mục trên host (Staging & Production)

```text
/var/www/vietnam-easy-rider/
├── current -> releases/20261209T100000Z-vietnam-easy-rider-v1.0.0
├── releases/
│   ├── 20261209T100000Z-vietnam-easy-rider-v1.0.0/
│   └── 20261208T100000Z-vietnam-easy-rider-v0.9.0/
└── shared/
    ├── .env                    # chmod 600, không nằm trong git/artifact
    └── storage/
        ├── app/media/          # ảnh private + WebP variants
        ├── framework/
        └── logs/
```

DocumentRoot của Nginx/Apache luôn trỏ duy nhất tới `/var/www/vietnam-easy-rider/current/public`.

## 2. Quy trình Build Artifact, Deploy & Rollback

### 2.1 Build Release Artifact (CI hoặc local)
- Trên GitHub Actions: chạy workflow `.github/workflows/release-artifact.yml` (thủ công qua `workflow_dispatch` hoặc khi đẩy tag `v*.*.*`).
- Hoặc build cục bộ trên máy build có PHP 8.5 + Node 22:
  ```bash
  composer install --no-dev --optimize-autoloader --classmap-authoritative --no-interaction
  npm ci && npm run build
  scripts/ops/build-release.sh v1.0.0-rc1 dist
  ```
- Đầu ra: `dist/vietnam-easy-rider-<version>.tar.gz` và `dist/vietnam-easy-rider-<version>.tar.gz.sha256` (đã loại bỏ `.git`, `.env`, `node_modules`, `tests`, cache runtime).

### 2.2 Deploy nguyên tử lên Staging / Production
```bash
scripts/ops/deploy-release.sh \
  /tmp/vietnam-easy-rider-v1.0.0-rc1.tar.gz \
  /var/www/vietnam-easy-rider \
  https://staging.vietnameasyrider.vn
```
Script tự động:
1. Kiểm tra checksum `.sha256`.
2. Giải nén vào `releases/<timestamp>-<version>` và gắn symlink `shared/.env`, `shared/storage`.
3. Đưa bản cũ vào maintenance (`php artisan down --retry=30`), chạy `migrate --force`, build cache (`config`, `route`, `view`, `event`).
4. Chuyển symlink `current` nguyên tử (`ln -sfn`), chạy `php artisan up` và `php artisan ops:smoke-check` + HTTP smoke `/up`, `/en/`, `/vi/`, `/sitemap.xml`.
5. Nếu có bất kỳ lỗi nào trước khi hoàn tất, `trap ERR` tự động khôi phục `current` về bản trước đó.

### 2.3 Rollback Code tức thời
```bash
# Tự động quay về bản phát hành gần nhất trước current
scripts/ops/rollback-release.sh /var/www/vietnam-easy-rider "" https://staging.vietnameasyrider.vn
```

### 2.4 Quy tắc tương thích Migration (Expand-Contract)
- Mọi migration trong v1.x chỉ được **thêm cột nullable / thêm bảng / thêm index** (tương thích ngược với release `N-1` khi rollback code).
- Không xóa cột hoặc đổi kiểu phá vỡ dữ liệu trong cùng 1 release; nếu cần dọn cột cũ, tách sang release sau khi release mới đã chạy ổn định.

## 3. Backup Mã Hóa Off-Host & Diễn Tập Restore (AC15)

### 3.1 Thiết lập khóa mã hóa (ngoài `public/` và ngoài git)
```bash
mkdir -p /etc/vietnam-easy-rider
openssl rand -base64 48 > /etc/vietnam-easy-rider/backup.key
chmod 600 /etc/vietnam-easy-rider/backup.key
```

### 3.2 Chạy Backup mã hóa AES-256-CBC + Off-Host Sync
```bash
export BACKUP_ENCRYPTION_KEY_FILE=/etc/vietnam-easy-rider/backup.key
export OFFHOST_SYNC_CMD='rclone copy /var/backups/vietnam-easy-rider/ remote-s3:ver-backups/'
scripts/ops/backup-offhost.sh /var/www/vietnam-easy-rider/current /var/backups/vietnam-easy-rider
```
Cron khuyến nghị trên host (`02:30` hàng ngày, đảm bảo **RPO ≤ 24h**):
```cron
30 2 * * * BACKUP_ENCRYPTION_KEY_FILE=/etc/vietnam-easy-rider/backup.key OFFHOST_SYNC_CMD="rclone copy /var/backups/vietnam-easy-rider/ remote-s3:ver-backups/" /var/www/vietnam-easy-rider/current/scripts/ops/backup-offhost.sh /var/www/vietnam-easy-rider/current /var/backups/vietnam-easy-rider >> /var/log/ver-backup.log 2>&1
```

### 3.3 Khôi phục trên Staging & đo RTO
```bash
export BACKUP_ENCRYPTION_KEY_FILE=/etc/vietnam-easy-rider/backup.key
scripts/ops/restore-backup.sh \
  /var/backups/vietnam-easy-rider/ver-backup-<TIMESTAMP>.tar.gz.enc \
  /var/www/vietnam-easy-rider-staging/current
```
Script tự động kiểm tra `.sha256`, giải mã AES-256-CBC, phục hồi DB + `storage/app/media`, chạy `migrate --force`, `optimize:clear`, `ops:smoke-check`, và in ra thời gian **RTO (giây)**.

## 4. Kế hoạch Reconcile Inquiry sau khi Restore DB

Nếu sự cố buộc phải restore DB về thời điểm `T_backup`, các yêu cầu tư vấn (`inquiries`) khách gửi trong khoảng `[T_backup, T_incident]` có thể không có trong bảng `inquiries` sau khi khôi phục. Quy trình đối soát đảm bảo **không mất yêu cầu khách**:

1. **Mở hộp thư nhận thông báo admin (`INQUIRY_NOTIFICATION_TO`)** và lọc toàn bộ email tiêu đề chứa mã tham chiếu `VER-` trong khung thời gian `[T_backup, T_incident]`.
2. **Đối chiếu mã `public_reference` (`VER-XXXXXX`)** với danh sách hiện có trong `/admin/inquiries` (hoặc truy vấn `SELECT public_reference FROM inquiries WHERE created_at >= '<T_backup>'`).
3. **Liên hệ & ghi nhận bổ sung:** Với mọi mã `VER-*` có trong email admin nhưng thiếu trong DB sau restore:
   - Phản hồi khách ngay qua email/WhatsApp/Zalo theo thông tin trong email thông báo admin để xác nhận lịch trình.
   - Ghi nhận lại yêu cầu hoặc tạo ghi chú xử lý nội bộ để đội ngũ theo dõi tiếp, không để sót khách.
4. **Kiểm tra Outbox:** Chạy `php artisan notifications:dispatch-outbox` sau khi hệ thống hoạt động trở lại; không gửi trùng email cho các mã `VER-*` đã được xác nhận gửi thành công trước đó.

## 5. Nhật ký diễn tập (Drill Log)

- **Diễn tập tự động cục bộ (automated test trong `OperationsSmokeAndBackupTest`):**
  - Kiểm tra cú pháp `bash -n` cho toàn bộ 5 script trong `scripts/ops/`.
  - Diễn tập end-to-end: tạo backup mã hóa AES-256-CBC (SQLite DB + media + `.env`) → xác minh checksum `.sha256` → xóa sạch DB & media → khôi phục bằng `restore-backup.sh` → xác minh toàn vẹn dữ liệu & media (RTO đo cục bộ < 5 giây).
- **Hạng mục cần hoàn tất trên Staging host thật trước khi đóng `#36`:**
  - [ ] Chạy `deploy-release.sh` và `rollback-release.sh` trên Staging host thật.
  - [ ] Chạy `backup-offhost.sh` (đồng bộ off-host) và `restore-backup.sh` trên Staging DB MySQL 8.4, ghi lại số đo **RPO / RTO** thực tế (mục tiêu ≤ 24h / ≤ 4h) và kết quả `php artisan ops:smoke-check`.
