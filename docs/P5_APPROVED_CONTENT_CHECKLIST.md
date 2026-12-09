# P5-04 — Owner-Approved Content Loading & Launch Checklist (VI / EN)

Tài liệu nghiệm thu và vận hành cho issue `#33` (`[P5-04] Nhập và kiểm nội dung thật VI/EN`, Đặc tả v2.0 `§9.3`, `§17`, `§18`).

## 1. Nguyên tắc dữ liệu thật (Zero Fabrication)

- **Không tự bịa** giá tour chưa duyệt, đánh giá khách hàng giả, email `.test`, hay địa chỉ pháp lý chưa xác nhận.
- `LocalFixtureSeeder` chỉ chạy ở môi trường local/test và bị chặn hoàn toàn ở `production`.
- Toàn bộ ảnh sử dụng đều lấy từ bộ ảnh bản quyền do Owner cung cấp trong `docs/ui-preview/media/`, nạp qua `StoreMedia` để sinh đầy đủ WebP responsive variants (`240..1600`) cùng `alt_text` song ngữ EN/VI.

## 2. Quy trình nạp nội dung và dọn fixture

```bash
# 1. Xem trước các bản ghi fixture cần dọn (không thay đổi DB)
php artisan content:purge-fixtures --dry-run

# 2. Dọn sạch dữ liệu fixture mẫu (review "(Fixture)", email .test, ghi chú "Local fixture data")
php artisan content:purge-fixtures

# 3. Nạp nội dung đã được Owner duyệt + bản nháp có cấu trúc (idempotent, chạy lại an toàn)
php artisan content:load-approved

# 4. Kiểm tra rò rỉ fixture, tính song ngữ, media và SEO meta (chuẩn claude-seo)
php artisan content:audit-launch

# 5. Sau khi Owner hoàn tất duyệt & publish các mục còn lại trong Filament, chạy chế độ strict:
php artisan content:audit-launch --strict
```

## 3. Nội dung đã được Owner duyệt & tự động Publish

Nguồn xác nhận: Issue `#4` và `docs/BUON_MA_THUOT_DA_LAT_TOUR.md`.

| Hạng mục | Trạng thái | Đường dẫn EN | Đường dẫn VI |
| --- | --- | --- | --- |
| Brand & Contacts | Published (`site_settings`) | `+84 772 219 890`, WhatsApp, Zalo, Instagram | `+84 772 219 890`, WhatsApp, Zalo, Instagram |
| Trang chủ | Published | `/en` | `/vi` |
| Giới thiệu | Published | `/en/about` | `/vi/gioi-thieu` |
| Liên hệ & Tư vấn | Published | `/en/contact` | `/vi/lien-he` |
| Tour #1: Buôn Ma Thuột – Đà Lạt (2N1Đ, `2,000,000 VND`/khách) | Published | `/en/tours/buon-ma-thuot-to-da-lat-2-days` | `/vi/tour/buon-ma-thuot-di-da-lat-2-ngay` |
| Danh sách Tour | Published | `/en/tours` | `/vi/tour` |
| FAQ cốt lõi (4 câu hỏi song ngữ) | Visible | `/en/faq` | `/vi/cau-hoi-thuong-gap` |

### Kiểm tra SEO Meta (theo chuẩn `AgriciDaniel/claude-seo`)

- Tất cả các trang và tour đã publish đều có `meta_title` riêng biệt (≤ 65 ký tự) và `meta_description` đầy đủ (≤ 165 ký tự) cho cả `en` và `vi`.
- Slug song ngữ chuẩn kebab-case, không trùng lặp, có cặp `hreflang` `en`/`vi`/`x-default` và `canonical` chuẩn xác.
- CTA chính liên kết tới form tư vấn, `tel:+84772219890`, `https://wa.me/84772219890`, `https://zalo.me/84772219890`, và Instagram chính thức.

## 4. Danh sách Bản nháp chờ Owner xác nhận & Publish trong Filament

Để đạt đủ mục tiêu `§9.3` (3 tour, 2 xe thuê, 1 dịch vụ dạy lái, 5 trang cốt lõi, đánh giá có nguồn xác thực), các bản ghi sau đã được nạp sẵn ở trạng thái **Draft** (không rò rỉ ra public) để Owner rà soát và bấm Publish trong `/admin`:

- [ ] **Site Settings → Contact Email:** Nhập email liên hệ chính thức (không dùng `.test`).
- [ ] **Tour #2 (Draft):** `Buon Ma Thuot to Nha Trang Coast (2 Days)` (`buon-ma-thuot-to-nha-trang-2-days` / `buon-ma-thuot-di-nha-trang-2-ngay`) — nhập giá VND, rà điều khoản bao gồm rồi bấm **Publish**.
- [ ] **Tour #3 (Draft):** `Buon Ma Thuot to Hoi An via Ho Chi Minh Trail (4 Days)` (`buon-ma-thuot-to-hoi-an-4-days` / `buon-ma-thuot-di-hoi-an-4-ngay`) — nhập giá VND, rà lịch trình 4 ngày rồi bấm **Publish**.
- [ ] **Rental #1 (Draft):** `Honda CRF300L` (`honda-crf300l` / `thue-xe-honda-crf300l`) — nhập giá thuê/ngày (VND) rồi bấm **Publish**.
- [ ] **Rental #2 (Draft):** `Honda Air Blade` (`honda-air-blade` / `thue-xe-honda-air-blade`) — nhập giá thuê/ngày (VND) rồi bấm **Publish**.
- [ ] **Lesson Service (Draft):** `Motorbike Riding Lessons in Buon Ma Thuot` — nhập học phí/buổi (VND) rồi bấm **Publish**.
- [ ] **Legal Pages (Draft):** `Terms & Booking Policy` (`/en/terms`, `/vi/dieu-khoan`) và `Privacy Policy` (`/en/privacy`, `/vi/chinh-sach-bao-mat`) — rà soát câu chữ pháp lý rồi bấm **Publish**.
- [ ] **Launch Guide Article (Draft):** `Planning Your Buon Ma Thuot to Da Lat Motorbike Ride` — rà soát nội dung rồi bấm **Publish** (tùy chọn).
- [ ] **Verified Reviews:** Nhập ít nhất 1 đánh giá khách thật kèm `source_url` (Google Maps/TripAdvisor) hoặc `consent_reference` xác thực.
- [ ] **Chạy kiểm tra cuối:** `php artisan content:audit-launch --strict` trả mã thoát `0`.
