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

## Quyết định đang chờ

PHP 8.5.4 và SQLite chứng minh stack chạy cục bộ. Issue #2 cần xác nhận PHP CLI/web và phiên bản MySQL hoặc MariaDB trên host, quyền trỏ web root, GD, cron thật và SMTP outbound. Sau khi có môi trường đó, resolve Composer theo đúng nền tảng mục tiêu, chạy lại kiểm thử và chốt ADR/lockfiles cho issue #6. Giữ SQLite cho kiểm thử nhanh nếu hữu ích và dùng DB production tương ứng trong CI tích hợp.
