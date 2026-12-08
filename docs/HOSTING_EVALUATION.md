# Shortlist hosting · Issue #2

Giá công khai ghi nhận 08/12/2026. Tất cả ứng viên còn cần kiểm tra trên tài khoản thử hoặc xác nhận trực tiếp với nhà cung cấp. Owner quyết định trước khi đăng ký.

| Gói | Chi phí công khai | Bằng chứng và điểm cần xác minh |
| --- | --- | --- |
| AZDIGI AZ Pro 2 | 540.000 đ cho kỳ hạn 12 tháng trên trang sản phẩm. Cổng đặt hàng hiện 54.000 đ/tháng. Cần báo giá gia hạn và thuế bằng văn bản. | 6 GB, SSH/Web Terminal, cron và sao lưu hàng ngày được công bố. Kiểm PHP CLI/web, DB, web root `public/`, timeout cron và restore ra ngoài host. [Thông số](https://azdigi.com/pro-hosting) · [Giá](https://my.azdigi.com/store/az-pro-hosting-2025) |
| Hostinger Premium | 125.900 đ/tháng khi gia hạn, tương đương 1.510.800 đ/năm trước các khoản khác ở mức giá công bố. Ưu đãi và tổng thanh toán kỳ đầu phụ thuộc kỳ hạn. | Có SSH/Composer 2 và cron trên web hosting. Cần kiểm phiên bản PHP CLI riêng, web root, backup off-host và tổng chi phí tên miền từ năm thứ hai. [Giá](https://www.hostinger.com/vn/web-hosting) · [Composer](https://www.hostinger.com/support/5792078-how-to-use-composer-at-hostinger/) · [Cron](https://www.hostinger.com/support/which-server-capabilities-are-supported-at-hostinger/) |

Ưu tiên lấy báo giá AZ Pro 2 trước vì phần chi phí công khai để lại khoảng trống cho tên miền và sao lưu. Gói STEP Laravel có công bố SSH, Composer, web root và cron, có thể dùng làm phương án đối chiếu nếu ứng viên đầu tiên không đạt. [STEP Laravel](https://step.com.vn/hosting/laravel)

## Bằng chứng cần có trước khi duyệt

- [ ] Báo giá năm hai gồm thuế, tên miền, email/SMTP, backup off-host, giới hạn tài nguyên.
- [ ] PHP CLI và web cùng phiên bản dự kiến. Composer kiểm đủ DOM, cURL, mbstring, PDO, extensions MySQL/MariaDB, Intl và GD/Imagick, cùng giới hạn bộ nhớ/upload thực tế.
- [ ] HTTPS và document root chỉ trỏ `public/`. Dùng SSH chạy migrate/rollback trên môi trường thử. Kiểm symlink hoặc phương án thay thế cho ảnh public.
- [ ] Chạy tác vụ cron 1–5 phút với timeout thực, gửi email qua SMTP thử và lưu timestamps. Bằng chứng ghi phiên bản DB và hành vi backup/export/restore.
- [ ] Owner xác nhận ngân sách, nhà cung cấp và lần kiểm thử trên tài khoản đã cấp quyền.

Yêu cầu Laravel 13 và web root tham khảo [tài liệu triển khai chính thức](https://laravel.com/docs/13.x/deployment).
