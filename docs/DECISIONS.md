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

## Đầu vào kinh doanh và giao diện P0

Owner xác nhận các nội dung dưới đây ngày 15/12/2026 trong [Issue #4](https://github.com/DinhXuanKhuong/Vietnam-Easy-Rider/issues/4). Dữ liệu trên website được đồng bộ qua [Issue #109](https://github.com/DinhXuanKhuong/Vietnam-Easy-Rider/issues/109).

| Hạng mục | Quyết định |
| --- | --- |
| Thương hiệu, địa chỉ và liên hệ | Buon Ma Thuot Easy Rider, 218 Hung Vuong St, Buon Ma Thuot, Dak Lak, Vietnam. Số liên hệ +84 772 219 890, email booking@bmteasyrider.com. Dùng logo, bộ favicon và tài sản hình ảnh có quyền sử dụng theo nguồn Owner duyệt. |
| Ngôn ngữ và URL | Tiếng Anh mặc định. URL gốc chuyển đến `/en`. Bản Việt ở `/vi`. Giữ URL đã xuất bản và chuyển hướng nếu đổi slug. |
| Tour | Khởi hành từ Buôn Ma Thuột. Tour đã chốt giá dùng 80 USD hoặc 2.000.000 ₫ mỗi khách/ngày, gồm chỗ ngủ, vé tham quan và xăng. Giữ báo giá riêng cho tour mới đến khi lịch trình và dịch vụ được xác nhận. Điều kiện đổi/hủy trước 10 ngày qua email và không đặt cọc/thanh toán trước áp dụng cho tour. |
| Thuê xe | Dùng bảng giá thuê theo ngày đã duyệt ở #97. Honda CRF300L có giá 30 USD hoặc 800.000 ₫/ngày. Tiền cọc, giấy tờ và đổi/hủy xác nhận riêng với từng khách thuê. |
| Dạy lái | Giữ 50 USD/ngày ở bản Anh và 1.300.000 ₫/ngày ở bản Việt. |
| Hiển thị tiền tệ | Bản Việt dùng VND, bản Anh ưu tiên giá USD Owner đã duyệt. Nếu chỉ có VND, cho phép hiển thị USD tham khảo theo tỷ giá cấu hình 26.667 ₫/USD. Tour đang báo giá vẫn giữ thông báo báo giá. |
| Bản đồ | Thêm nút Google Maps chỉ đường đến địa chỉ 218 Hùng Vương đã xác nhận, dùng truy vấn địa chỉ khi chưa có link ghim riêng. Giữ liên kết hồ sơ Google Maps Đà Lạt làm nguồn đánh giá. |
| Quyền Editor | Cho phép tạo, sửa và xem trước bản nháp. Owner quản lý nội dung đã xuất bản, publish/archive và xem thông tin booking. |
| Chính sách và nội dung | Bản Anh–Việt của Điều khoản và Quyền riêng tư đã được duyệt và phát hành ở #100. Giữ mốc 365 ngày theo chính sách đã duyệt. Fixture chỉ dùng local/test. |

Bố cục trang chủ, chi tiết tour, mobile và trang quản trị đã có mẫu [giao diện song ngữ](ui-preview/README.md), kiểm tra responsive ở #78 và nghiệm thu staging ở #37. Owner đã thử xuất bản tour Anh–Việt qua admin ở #17.

## Tìm kiếm Anh–Việt sau phát hành (#120)

Lưu văn bản đã chuẩn hóa khi lưu bản dịch và điền cho dữ liệu hiện có bằng migration. Tìm kiếm công khai dùng cùng quy tắc trên SQLite, MySQL và MariaDB. Tên và điểm đến khớp trực tiếp đứng trước tên thay thế, sau đó đến phần mô tả. Lựa chọn sắp xếp giá hoặc thời lượng của khách vẫn được ưu tiên trong danh mục tour.

Chấp nhận lỗi gõ nhỏ ở địa danh và tên xe phổ biến. Kết quả khớp đúng vẫn đứng trước kết quả gần đúng. Không tự sửa chữ số trong mã xe.

## Địa chỉ doanh nghiệp (#122)

Địa chỉ Buôn Ma Thuột lấy từ cài đặt Liên hệ Anh–Việt do Owner quản lý. Footer, trang Liên hệ, hai trang pháp lý và dữ liệu doanh nghiệp trên trang chủ dùng cùng địa chỉ theo ngôn ngữ. Các liên kết Google Maps lấy đích từ địa chỉ hiển thị. Nội dung lưu chỉ bỏ địa chỉ cũ trùng lặp ở Điều khoản và Chính sách quyền riêng tư. Chi tiết lịch sử của chi nhánh Đà Lạt tiếp tục nằm trong trang Giới thiệu.
