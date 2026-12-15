# Quyết định triển khai

## Ngôn ngữ mặc định

Owner đã xác nhận tiếng Anh ngày 08/12/2026. URL `/` chuyển tới `/en/` bằng HTTP 302. Các trang tiếng Việt nằm dưới `/vi/`, với chuyển ngôn ngữ theo từng trang khi có bản tương ứng.

## Môi trường xác minh đầu tiên

Dùng PHP 8.5.4, Laravel 13, Filament 5 và SQLite cho local. Lockfile hiện yêu cầu PHP từ 8.4.1. Xác nhận phiên bản PHP, MySQL hoặc MariaDB, SMTP và cron trên host đích trước khi cấu hình staging hoặc production.

## Hosting đã nghiệm thu

Ngày 15/12/2026 Owner xác nhận tiếp tục dùng Hostinger Premium và chấp nhận chênh lệch với ngân sách kế hoạch. Dự toán hosting và tên miền chính khoảng 2,03 triệu ₫/năm khi các dịch vụ phụ trợ trong hạn mức miễn phí. [Hồ sơ ngân sách và checklist](HOSTING_EVALUATION.md).
