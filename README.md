# Vietnam Easy Rider

Website song ngữ cho tour xe máy, thuê xe, dạy lái và gửi yêu cầu liên hệ. Quản trị viên cập nhật nội dung và xử lý yêu cầu qua trang admin.

## Bố cục repository

| Thư mục | Vai trò |
| --- | --- |
| `app/` | Backend Laravel và Filament theo ADR P0 |
| `database/` | Migrations và fixtures |
| `routes/` | Web routes và scheduler |
| `resources/views/` | Frontend Blade SSR |
| `tests/Feature/` | Kiểm thử nghiệp vụ từ HTTP, admin và queue |
| `docs/` | Roadmap, quyết định kỹ thuật và hướng dẫn vận hành |
| `.github/` | Kiểm tra quy ước nhánh và mẫu PR |

Bootstrap framework, dependency và cấu hình chạy local nằm trong [issue #6](https://github.com/DinhXuanKhuong/Vietnam-Easy-Rider/issues/6), sau khi [spike #3](https://github.com/DinhXuanKhuong/Vietnam-Easy-Rider/issues/3) xác nhận stack.

## Quy trình phát triển

Tạo một nhánh `<số issue>-<ten-task>` từ `dev` cho mỗi phần việc có code. Mở PR về `dev`, ghi `Refs #<số issue>` và kiểm tra tiêu chí nghiệm thu. Phát hành qua PR từ `dev` vào `main` sau khi staging và Owner UAT đạt.

[GitHub Project](https://github.com/users/DinhXuanKhuong/projects/4) · [Roadmap MVP](docs/ROADMAP.md) · [Hướng dẫn Coding Agent](AGENTS.md)

## Chạy website và admin cục bộ

Dùng PHP 8.5 với PDO SQLite, DOM, cURL, mbstring, Intl, Zip và Composer 2. Build frontend với Node 22 và npm. `composer check-platform-reqs` kiểm tra đủ phần mở rộng sau khi cài.

```bash
composer install
test -f .env || cp .env.example .env
touch database/database.sqlite
npm ci
npm run build
# Chạy key:generate lúc tạo môi trường lần đầu.
php artisan key:generate
php artisan migrate
php artisan site:create-admin
php artisan serve --no-reload --host=127.0.0.1 --port=4182
```

`/` chuyển sang tiếng Anh tại `/en/`. Trang tiếng Việt ở `/vi/`. Gửi mẫu liên hệ với email thử, rồi đăng nhập tại `/admin` để xem trong Inquiries. Tài khoản thường bị từ chối ở admin.

```bash
composer check-platform-reqs
php artisan test
vendor/bin/pint --test
```

Ảnh và các trang được build từ mẫu đã duyệt. Trang public dùng Laravel để trả HTML, form liên hệ dùng CSRF, validation và ghi DB. Bản cục bộ dùng SQLite. Các thông báo email, luồng nghiệp vụ tour/thuê xe đầy đủ và kiểm thử DB/cron/SMTP trên hosting nằm trong các issue tiếp theo. Chạy web ở loopback khi dùng dữ liệu mẫu.
