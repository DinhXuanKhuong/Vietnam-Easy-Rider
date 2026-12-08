# Bản duyệt giao diện · Issue #4

Bản duyệt tĩnh của thiết kế Stitch, gồm 17 mẫu trang cho mỗi ngôn ngữ. Chạy bằng Node 22 và Python 3 từ thư mục gốc.

```bash
node docs/ui-preview/build.mjs
python3 -m http.server 4173 --bind 127.0.0.1 --directory docs/ui-preview/dist
```

Mở `http://127.0.0.1:4173/vi/` hoặc `/en/`. Menu, lọc tour theo điểm đến và số ngày, đổi ngôn ngữ theo từng trang và kiểm tra trường biểu mẫu chạy trong bản duyệt. Biểu mẫu dùng dữ liệu thử tại chỗ. HTML được sinh trước và có `noindex`.

## Thiết kế

- Giữ xanh rừng, nền ngà, đất nung, Lora và Be Vietnam Pro từ Stitch. CTA dùng đất nung đậm hơn để chữ trắng dễ đọc.
- Dùng bố cục biên tập ảnh lớn, đường kẻ mảnh theo lịch trình, điều hướng rõ ở mobile và cùng một bộ thành phần cho hai locale.
- Dùng ảnh do Owner cung cấp cho trang đầu, các điểm đến, đoàn xe, dạy lái và mẫu xe. Các trang tour dùng ảnh tương ứng với điểm đến hoặc ảnh minh họa cao nguyên. WebP tạo từ ảnh đã chọn và bỏ metadata.
- Astryx cung cấp tài liệu tham chiếu về shell và mobile nav. Hallmark và 21st dùng để rà UI. Cách dùng nét mảnh từ Hairline được áp dụng ở lịch trình. Áp dụng bộ rà copy, spacing và hierarchy của [Unslop, Damir Sokolovsky](https://github.com/heydamir/unslop). Bản duyệt chạy bằng HTML, CSS và JavaScript thuần.

## Đầu vào còn cần xác nhận

Logo, danh mục và tồn kho xe, giá, thông tin liên hệ, điều khoản, chính sách riêng tư và quyền biên tập. Owner đã chọn tiếng Anh làm mặc định. URL gốc đi tới tiếng Anh. Các luồng production được đưa vào Blade và nối với dữ liệu thật theo roadmap.
