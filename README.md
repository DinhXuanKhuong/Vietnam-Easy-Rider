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

`/` chuyển sang tiếng Anh tại `/en/`. Trang tiếng Việt ở `/vi/`. Gửi mẫu liên hệ với email thử, rồi đăng nhập Owner tại `/admin` để xem trong Inquiries.

Owner phải đăng ký ứng dụng xác thực ở lần đăng nhập đầu và lưu mã khôi phục ở nơi riêng tư. Lệnh `php artisan site:create-admin --role=editor` tạo tài khoản Editor có quyền vào admin. Inquiries chỉ dành cho Owner. Migration chuyển các tài khoản admin hiện có thành Owner. Sau khi cập nhật môi trường thử, kết thúc phiên admin cũ và đăng nhập lại để kiểm tra thiết lập MFA. Luồng đặt lại mật khẩu dùng mailer của môi trường và token có hạn 30 phút. Dùng mailer thử khi kiểm tra cục bộ.

Thư viện ở `/admin/media` nhận JPEG, PNG và WebP tối đa 8 MB, 12 megapixel. PHP cần GD có WebP. Các bản WebP được lưu ở `storage/app/private/media` và thư mục này cần đi cùng cơ sở dữ liệu khi sao lưu. Owner và Editor xem ảnh nháp qua admin. Ảnh cover, gallery hoặc ảnh lịch trình có URL công khai khi được gắn với ít nhất một tour đã xuất bản.

Trong `/admin/tours`, Owner và Editor có thể nhập và nhân bản bản nháp. Nếu chưa có vùng hoặc danh mục, tạo mục mới cạnh ô chọn tương ứng. Tải ảnh trước vào Media library, sau đó chọn ảnh bằng alt text hoặc Image ID. Để thay đổi thứ tự ngày, điểm dừng hoặc ảnh gallery, dùng nút lên/xuống hoặc kéo thả.

Sau khi lưu, mở tour để dùng **Private preview**. Link xem trước cần đăng nhập admin và hết hạn sau 30 phút. Owner có thể xuất bản tour đủ nội dung VI/EN, cập nhật công khai sau khi xác nhận hoặc chuyển tour sang trạng thái lưu trữ. URL cũ chuyển 301 theo đúng ngôn ngữ khi tour còn công khai. Tour chuyển lại bản nháp phải được xuất bản lại để hiện trên website.

```bash
composer check-platform-reqs
php artisan test
vendor/bin/pint --test
```

Ảnh và các trang được build từ mẫu đã duyệt. Trang public dùng Laravel để trả HTML, form liên hệ dùng CSRF, validation và ghi DB. Bản cục bộ dùng SQLite. Các thông báo email, luồng nghiệp vụ tour/thuê xe đầy đủ và kiểm thử DB/cron/SMTP trên hosting nằm trong các issue tiếp theo. Chạy web ở loopback khi dùng dữ liệu mẫu.

## Kiểm tra trên GitHub

PR vào `dev` phải đặt tên nhánh theo số issue và ghi `Refs #<số issue>` ở đầu một dòng trong mô tả. PR phát hành vào `main` dùng nhánh `dev`.

Job `laravel-ci` cài từ hai lockfile, build frontend, chạy Pint và chạy cùng bộ PHPUnit trên SQLite, MariaDB 12.3.4 tương ứng Hostinger và MySQL 8.4 để kiểm tra khả năng tương thích. Job báo lỗi khi Composer audit có cảnh báo hoặc npm audit có cảnh báo mức `high` trở lên. Các DB CI chỉ dùng dữ liệu thử. Khi tái hiện lỗi liên quan DB ở local, dùng MariaDB 12.3.4, `DB_CONNECTION=mysql` và một DB thử riêng. Xem [ADR-01](docs/DECISIONS.md#adr-01--php-và-cơ-sở-dữ-liệu) và [hồ sơ kiểm thử](docs/LARAVEL_SPIKE.md).
