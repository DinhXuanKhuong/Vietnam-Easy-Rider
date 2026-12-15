# Spike Laravel và Filament · Issue #3

## Kết quả cục bộ ngày 08/12/2026

| Thành phần | Phiên bản hoặc kết quả |
| --- | --- |
| PHP | 8.5.4 CLI từ gói Ubuntu, dùng thư mục tạm |
| Laravel / Filament / Livewire | 13.45.0 / 5.12.5 / 4.4.12 |
| Frontend | Vite 8.4.1 / Tailwind 4.3.5, `npm run build` thành công |
| Composer | Resolve và `check-platform-reqs` thành công trên PHP 8.5.4 |
| Migrations | Tạo bảng users, cache, jobs thành công trên SQLite thử |
| Panel | Khách bị chuyển sang login, người dùng thường nhận 403, vai trò thử được đăng nhập qua Livewire và nhận dashboard 200 |
| Kiểm thử | 4 test, 13 assertions. GD resize ảnh 160×100 thành WebP 80×50 |
| Scheduler và email | `schedule:run` thực thi callback và gửi đúng một thư thử tới SMTP sink trên loopback |

## Tái lập

1. Có PHP CLI với các extension Laravel và GD/Intl/PDO phù hợp. Dùng Composer 2 và Node 22.
2. Tạo project thử qua `composer create-project laravel/laravel:^13.0`, chạy `composer require filament/filament:^5.0` và `php artisan filament:install --panels`.
3. Dùng DB dev riêng, tạo app key, chạy `php artisan migrate`, `php artisan test` và `composer check-platform-reqs`. Kiểm thử truy cập theo contract `FilamentUser`. Tài khoản thử dùng fixture.
4. Chạy `npm install` và `npm run build`. Môi trường build ghi cảnh báo thiếu tối ưu fallback font tùy chọn. Asset vẫn build thành công.
5. Cho một scheduler callback gửi thư fixture vào SMTP sink cục bộ. Đối chiếu thời điểm chạy, người nhận và số thư.

## Đối chiếu hiện hành ngày 15/12/2026

| Hạng mục | Bằng chứng |
| --- | --- |
| Lockfile | Laravel 13.46.0, Filament 5.12.5, Livewire 4.4.12, Tailwind 4.3.5 và Vite 8.4.1. `composer install`, `composer check-platform-reqs`, `npm ci` và `npm run build` chạy trên PHP 8.5.13 và Node 22.20.0. Build có cảnh báo fallback font tùy chọn. |
| Hostinger staging | PHP CLI/web 8.5.13. Composer 2.9.8, platform requirements cho gói runtime đạt. GD hỗ trợ WebP. `migrate:status` và `ops:smoke-check` đạt. DB trả MariaDB 12.3.4, InnoDB và utf8mb4 qua adapter `mysql`. |
| Đăng nhập, upload và cron | Owner đã tự tạo và xuất bản tour Anh–Việt qua admin có MFA trong [#17](https://github.com/DinhXuanKhuong/Vietnam-Easy-Rider/issues/17#issuecomment-7731743217). `MediaLibraryTest` kiểm ảnh giả, resize WebP và quyền xem. `schedule:list` trên staging xác nhận tác vụ outbox và queue mỗi phút, queue có `--max-time=40 --timeout=25`. |
| SMTP và phục hồi | `openssl s_client -starttls smtp` từ staging tới Resend cổng 587 xác minh TLS 1.3 và chứng chỉ. Các thư thử và bản sao phục hồi đã có bằng chứng ở [#80](https://github.com/DinhXuanKhuong/Vietnam-Easy-Rider/issues/80), [#86](https://github.com/DinhXuanKhuong/Vietnam-Easy-Rider/issues/86) và [#36](https://github.com/DinhXuanKhuong/Vietnam-Easy-Rider/issues/36#issuecomment-7721648623). |
| Tái lập MariaDB | Khởi động image chính thức `mariadb:12.3.4-noble`, đặt `APP_ENV=testing`, `DB_CONNECTION=mysql` và trỏ vào database thử. Chạy `php artisan migrate`, `php artisan migrate:rollback`, `php artisan migrate` và `php -d memory_limit=512M vendor/bin/phpunit`. CI chạy cùng suite trên SQLite, MariaDB 12.3.4 và MySQL 8.4. |

Xem [ADR-01](DECISIONS.md#adr-01--php-và-cơ-sở-dữ-liệu) cho lựa chọn môi trường, giới hạn và phương án thay thế.
