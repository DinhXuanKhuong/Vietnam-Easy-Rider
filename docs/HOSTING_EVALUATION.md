# Nghiệm thu hosting · Issue #2

Đối chiếu ngày 15/12/2026 với đặc tả v2.0 §12. Hostinger Premium là gói đang phục vụ dự án. Kiểm tra kỹ thuật trực tiếp trên staging và đối chiếu bằng chứng go-live đã lưu.

## Chi phí gia hạn và phương án thay thế

| Hạng mục | Giá và giới hạn đã kiểm tra | Nguồn |
| --- | --- | --- |
| Hostinger Premium | Hạn kế tiếp 12 tháng, phí gói 1.510.800 ₫, dòng thuế và phí 226.620 ₫, tổng 1.737.420 ₫. hPanel hiển thị dự kiến thu 19/12/2026 và hết hạn gói 02/01/2027. Gói hiện hữu có 100 GB, RAM 2.048 MB, 1 CPU, 400.000 inode, tối đa 80 tiến trình và 40 tác vụ PHP. | [hPanel Billing](https://hpanel.hostinger.com/billing/subscriptions) · [Giá công khai](https://www.hostinger.com/vn/web-hosting) · [Giới hạn theo phiên bản gói](https://www.hostinger.com/support/10717644-new-web-and-cloud-hosting-limits-at-hostinger/) |
| Tên miền chính | Cloudflare công bố 11,17 USD/năm cho gia hạn .com tại thời điểm đối chiếu. Ngày gia hạn 10/11/2027 đã xác minh trong #39. | [Cloudflare Registrar](https://pricing.registrar.cloudflare.com/?q=com) |
| Email và SMTP | Hộp thư Hostinger Free Business Email đi cùng gói hosting hiện tại. Owner xác nhận Resend Free. Theo bảng giá, Resend Free có hạn mức 100 thư/ngày. | [hPanel Email](https://hpanel.hostinger.com/emails) · [Resend Pricing](https://resend.com/pricing) · [Nghiệm thu #39](https://github.com/DinhXuanKhuong/Vietnam-Easy-Rider/issues/39#issuecomment-7731999199) |
| Backup | Gói Hostinger có backup hàng tuần. Backup độc lập dùng R2 Standard với hạn mức miễn phí theo tháng, phát sinh phí nếu vượt hạn mức. | [Hostinger](https://www.hostinger.com/vn/web-hosting) · [Cloudflare R2](https://developers.cloudflare.com/r2/pricing/) |
| AZDIGI AZ Pro 2 | Trang sản phẩm niêm yết 540.000 ₫/12 tháng, cổng đặt hàng niêm yết 54.000 ₫/tháng. Giá trang sản phẩm chưa VAT. Gói có 6 GB, 2 vCPU, 2 GB RAM và backup hàng ngày. Giá gia hạn của tài khoản và tương thích ứng dụng cần xác minh nếu chuyển. | [Trang sản phẩm](https://azdigi.com/pro-hosting) · [Cổng đặt hàng](https://my.azdigi.com/store/az-pro-hosting-2025) |
| STEP Laravel Basic | Giá công khai tham khảo 35.000 ₫/tháng, 10 GB, 1,5 GB RAM, 1 CPU, 2 ứng dụng và backup hàng tuần. Bảng giá chỉ liệt kê PHP 8.1–8.3, dưới mức tối thiểu của lockfile hiện tại. Cần xác nhận PHP, giá gia hạn và thuế trước khi chọn. | [STEP Laravel](https://step.com.vn/hosting/laravel) |

Hosting và tên miền chính khoảng **2,03 triệu ₫/năm** theo quy đổi tham chiếu, khi email/backup nằm trong mức miễn phí. Chi phí thực trả cho tên miền phụ thuộc tỷ giá và phí tại kỳ gia hạn. Tên miền cũ là khoản riêng. Ngày 15/12/2026 Owner xác nhận giữ Hostinger và chấp nhận chênh lệch so với ngân sách kế hoạch.

## Checklist kỹ thuật

| Điều kiện | Kết quả |
| --- | --- |
| PHP CLI và web, Composer và extension | Đạt. PHP 8.5.13 trên CLI và web CGI/FastCGI. CLI xác nhận DOM, cURL, mbstring, PDO MySQL, Intl, GD, OpenSSL, Fileinfo và ZIP. Composer 2.9.8, `composer check-platform-reqs --no-dev` đạt trên staging. |
| Bộ nhớ, upload, giới hạn gói | Đạt ngưỡng kỹ thuật. hPanel PHP Info và CLI đều ghi 512 MB memory, 256 MB upload và POST. Giới hạn upload ứng dụng vẫn là 8 MB. Theo dõi CPU, inode và I/O qua hPanel như lịch bảo trì. |
| HTTPS, web root, symlink, SSH | Đạt. SSH bằng key hoạt động. Web root staging resolve tới `public/` của bản phát hành, symlink `current` trỏ đúng release. Media dùng thư mục dùng chung và route của Laravel, không phụ thuộc `public/storage`. Bằng chứng HTTPS và hardening public root trong #35 và #38. |
| DB và migrations | Đạt trên staging. `SELECT VERSION()` trả MariaDB 12.3.4, InnoDB, utf8mb4. `migrate:status` và `ops:smoke-check` xác nhận 0 migration chờ. Restore và rollback staging có bằng chứng trong #36. Khác biệt giữa MariaDB host và MySQL CI được theo dõi trong #3. |
| Cron và SMTP outbound | Đạt. `schedule:list` ghi outbox và queue mỗi phút, queue `--max-time=40 --timeout=25`. Hostinger kết nối Resend cổng 587 bằng TLS 1.3, chứng chỉ hợp lệ. #36 có timestamp cron và #86 xác minh email mẫu Anh–Việt vào Inbox. |
| Backup, khôi phục và UAT | Đạt. #36 kiểm checksum, giải mã và khôi phục staging. #37 và #17 có nghiệm thu của Owner. #39 đã bàn giao quyền, lịch vận hành và mốc gia hạn. |

Bằng chứng GitHub: [#35 hardening](https://github.com/DinhXuanKhuong/Vietnam-Easy-Rider/issues/35) · [#36 backup](https://github.com/DinhXuanKhuong/Vietnam-Easy-Rider/issues/36) · [#38 phát hành](https://github.com/DinhXuanKhuong/Vietnam-Easy-Rider/issues/38) · [#86 SMTP](https://github.com/DinhXuanKhuong/Vietnam-Easy-Rider/issues/86).
