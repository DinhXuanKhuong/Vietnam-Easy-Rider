# Quyết định triển khai

## Ngôn ngữ mặc định

Owner đã xác nhận tiếng Anh ngày 08/12/2026. URL `/` chuyển tới `/en/` bằng HTTP 302. Các trang tiếng Việt nằm dưới `/vi/`, với chuyển ngôn ngữ theo từng trang khi có bản tương ứng.

## Môi trường xác minh đầu tiên

Dùng PHP 8.5.4, Laravel 13, Filament 5 và SQLite cho local. Lockfile hiện yêu cầu PHP từ 8.4.1. Kết quả này là mốc thử ban đầu. Cấu hình hiện hành nằm trong ADR-01 bên dưới.

## Hosting đã nghiệm thu

Ngày 15/12/2026 Owner xác nhận tiếp tục dùng Hostinger Premium và chấp nhận chênh lệch với ngân sách kế hoạch. Dự toán hosting và tên miền chính khoảng 2,03 triệu ₫/năm khi các dịch vụ phụ trợ trong hạn mức miễn phí. [Hồ sơ ngân sách và checklist](HOSTING_EVALUATION.md).


## ADR-01 — PHP và cơ sở dữ liệu

Dùng PHP **8.5** cho local và CI. Hostinger staging đã xác minh PHP **8.5.13** trên CLI và web. Stack ứng dụng dùng Laravel 13, Filament 5, Blade SSR, Tailwind 4 và Node 22 để build. Cài package từ các lockfile hiện hữu.

Dùng **MariaDB 12.3.4** với InnoDB và utf8mb4 làm môi trường kiểm thử tích hợp tương ứng Hostinger. Dùng `DB_CONNECTION=mysql` qua PDO MySQL để khớp adapter đang chạy trên staging. SQLite vẫn dùng cho vòng lặp nhanh. CI giữ thêm MySQL 8.4 để kiểm chứng khả năng tương thích khi cần chuyển host. Không dùng kết quả SQLite để thay cho kiểm thử tương thích với DB host.

Giới hạn ứng dụng là 8 MB và 12 megapixel mỗi ảnh. Hostinger đã xác minh 512 MB PHP memory, 256 MB upload/POST và GD WebP. Chạy scheduler mỗi phút, queue dừng khi hết việc với `--max-time=40 --timeout=25`. Dùng Resend SMTP và backup mã hóa trên R2.

Nếu host tương lai thiếu PHP 8.5, GD WebP, quyền trỏ `public/`, hoặc không đáp ứng cron/SMTP, thử ứng viên trên staging với cùng lockfile, chạy kiểm thử tích hợp và restore trước khi đề xuất chuyển. MySQL 8.4 là phương án tương thích nếu MariaDB không có sẵn. [Hồ sơ hosting](HOSTING_EVALUATION.md) · [Kết quả spike](LARAVEL_SPIKE.md).
