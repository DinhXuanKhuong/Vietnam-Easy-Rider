# P5-03 Performance Budget, Cache & Query Benchmark

Tài liệu nghiệm thu cho issue **`#32` (`[P5-03] Đo hiệu năng và tối ưu cache/query`)**, bám sát đặc tả v2.0 (`§10`, `AC14`).

## 1. Kiến trúc Cache File & Bảo vệ CSRF/PII

### 1.1 File Cache Namespace Versioning (`App\Support\PublicCache`)
- **Driver tương thích:** Hoạt động an toàn trên `file`, `database` và `array` (không dùng cache tags; **không bao giờ gọi `Cache::flush()`**).
- **An toàn tuần tự hóa Laravel 13:** `PublicCache` chuyển đổi Eloquent models/collections sang plain-array DTO trước khi ghi cache và khôi phục theo allowlist model công khai (`ALLOWED_MODELS`, loại hoàn toàn `App\Models\User`), giữ nguyên cấu hình bảo mật `allowed_classes => false` của Laravel 13 `FileStore`.
- **TTL ngắn:** Mặc định `PUBLIC_CACHE_TTL=45` giây (giới hạn `0–60s` trong `config/performance.php`).
- **Invalidation sau commit (`DB::afterCommit`):** Bất kỳ thay đổi nào qua Action hoặc Eloquent `saved`/`deleted` đều tăng version `ver:ns:{namespace}` (tự động cascade sang `home`, `sitemap`, `articles` khi cần), không ảnh hưởng key của ứng dụng khác cùng host.

| Namespace | Dữ liệu cache | Cascade khi bump |
| --- | --- | --- |
| `tours` | Danh sách tour chưa lọc (`p1..p10`), bộ lọc `choices`, `related` | `home`, `sitemap`, `articles` |
| `rentals` | Danh sách thuê xe (`p1..p10`) | `home`, `sitemap`, `articles` |
| `lessons` | Dịch vụ dạy lái đã xuất bản | `home`, `sitemap` |
| `articles` | Danh sách bài viết chưa lọc (`p1..p10`), danh mục, tour/xe liên quan | `home`, `sitemap` |
| `pages` | Nội dung trang tĩnh đã xuất bản theo `locale` + `page_key` | `home`, `sitemap` |
| `faqs` | Danh sách FAQ theo `locale`/`group` và nhóm hiện có | `home`, `sitemap` |
| `reviews` | Danh sách đánh giá công khai (`p1..p10`) | `home`, `sitemap` |
| `settings` | `SiteSettings::all()` và site media đã xuất bản | `home`, `sitemap` |
| `redirects` | Bản đồ redirect 301 đang hoạt động | `sitemap` |
| `home` / `sitemap` | Dữ liệu trang chủ song ngữ, `/sitemap.xml` | — |

### 1.2 Bảo vệ CSRF, Session, Admin & PII khỏi Shared Cache / Cloudflare
- **`Cache-Control: private, no-store`** bắt buộc trên:
  - `/en/contact/`, `/vi/lien-he/` (chứa CSRF `_token`, session flash `inquiry_reference`, thông báo lỗi form).
  - `POST /{locale}/inquiries` (xử lý inquiry + redirect).
  - `/en/search/`, `/vi/tim-kiem/` và các trang lọc catalog có query (`?q=`, `?region=`, `?duration=`, `?category=`).
  - Toàn bộ `/admin/*` qua middleware `AddNoIndexHeader` (Filament, Livewire, auth, inbox PII).
  - Toàn bộ signed preview URLs (`/admin/*-preview/*`).
- **`Cache-Control: public, no-cache`** trên các trang HTML công khai chỉ đọc và `/media/*` (Cloudflare mặc định **không** cache HTML toàn site; chỉ cache static assets hashed trong `/build/*` và `/site-preview/*`; không bật rule *Cache Everything*).

## 2. Tối ưu SQL & Kết quả `EXPLAIN` trên MySQL 8.4

### Các tối ưu đã áp dụng
1. Loại bỏ subquery `whereHas(... ->published())` (`EXISTS` tương quan dư thừa) trên các truy vấn đã `INNER JOIN` bảng `tours`, `rentals`, `articles` tại `PublicTours`, `PublicRentals`, `PublicArticles`, `PublicPages`.
2. Chọn rõ cột hiển thị card (`id`, `*_id`, `locale`, `slug`, `title`, `excerpt`, ...) thay vì `SELECT *`, tránh tải cột `LONGTEXT` (`body`) không dùng trên trang chủ/danh sách; bỏ eager-load `article.author` không dùng trên card blog.
3. Thêm migration `2026_12_09_000016_add_performance_indexes.php` bổ sung composite index `faqs_is_visible_sort_order_index` trên `faqs(is_visible, sort_order)`.

### Kết quả `EXPLAIN` thực tế trên MySQL 8.4 (`ver_test`)
| Truy vấn nóng | Bảng dẫn & Index dùng | Join thứ cấp | Ghi chú |
| --- | --- | --- | --- |
| Unfiltered FAQs (`GET /en/faq/`, Home) | `faqs` → `ref` trên **`faqs_is_visible_sort_order_index`** (`Using index`) | `faq_translations` → `eq_ref` (`faq_id, locale`) | Covering index, **0 filesort**, 0 correlated subquery |
| Reviews (`GET /en/reviews/`, Home) | `reviews` → `ref` trên `reviews_is_visible_is_featured_sort_order_index` | `review_translations` → `eq_ref` (`review_id, locale`) | 0 correlated subquery |
| Tour catalog (`GET /en/tours/`) | `tour_translations` → `ref` (`locale, slug`) | `tours` → `eq_ref` (`PRIMARY`) | 0 correlated `EXISTS` subquery; warm cache 0–2 queries |
| Rental catalog (`GET /en/motorbike-rental/`) | `rental_translations` → `ref` (`locale, slug`) | `rentals` → `eq_ref` (`PRIMARY`) | 0 correlated `EXISTS` subquery; warm cache 0–2 queries |
| Article catalog (`GET /en/blog/`) | `article_translations` → `ref` (`locale, slug`) | `articles` → `eq_ref` (`PRIMARY`) | 0 correlated `EXISTS` subquery, bỏ cột `body` và `author` |

## 3. Baseline vs Sau tối ưu (Số đo thực tế)

### 3.1 Môi trường đo & Hồ sơ
- **Origin local:** Docker PHP 8.5.13 (`php -S 127.0.0.1:18082`, `PHP_CLI_SERVER_WORKERS=4`, `APP_DEBUG=false`, `CACHE_STORE=file`, `MAIL_MAILER=log`, SQLite đã seed `LocalFixtureSeeder` + tour & bài viết song ngữ EN/VI). **Lưu ý:** PHP CLI built-in server không chạy OPcache/PHP-FPM.
- **Trình duyệt lab:** Google Chrome headless, viewport mobile `412×823` (`DPR=2.625`), `4× CPU throttling`, median 3 lần chạy trên 5 trang đại diện (xóa cache trình duyệt giữa các lần).

### 3.2 Smoke Load 5 users đồng thời (Baseline `PUBLIC_CACHE_TTL=0` vs Warm File Cache `PUBLIC_CACHE_TTL=45`)
| Kịch bản | Baseline (Cold / TTL=0) | Sau tối ưu (Warm File Cache, TTL=45) | Mục tiêu §10 | Trạng thái |
| --- | --- | --- | --- | --- |
| Backend read (50 req, 5 concurrent users) | `p50 = 193.6 ms`, `p95 = 794.1 ms`, `errors = 0%` | `p50 = 146.5 ms` (**-24.3%**), `p95 = 661.0 ms`, `errors = 0%` | `p95 <= 500 ms` (staging warm) | Cần đo lại trên staging PHP-FPM + OPcache (xem mục 4) |
| Inquiry `POST /en/inquiries` (không chờ SMTP) | `p50 = 52.7 ms`, `p95 = 107.1 ms`, `errors = 0%` | `p50 = 37.3 ms`, `p95 = 110.9 ms` (giới hạn `throttle:8,1` hoạt động đúng) | `p95 <= 1,000 ms` | **Đạt** (~9× nhanh hơn ngân sách) |
| Query count Home `/en/` (PHPUnit file cache) | Cold: 13+ queries | Warm: `<= 3` queries | Giảm query đọc lặp | **Đạt** |
| Query count `/sitemap.xml` (PHPUnit file cache) | Cold: > 10 queries | Warm: **`0` queries** | Cache file | **Đạt** |
| Publish / Archive propagation | Immediate sau commit | Immediate (`< 1s` sau commit, test tự động xác minh) | `<= 60s` | **Đạt** |

### 3.3 Mobile Lab (Median 3 lần trên 5 trang đại diện)
| Trang đại diện | TTFB (median) | FCP (median) | DOM Complete (median) | Initial Transfer (median) | Public JS (raw / gzip) |
| --- | ---: | ---: | ---: | ---: | ---: |
| `/en/` | `58.8 ms` | `188.0 ms` | `271.8 ms` | `153.0 KB` | `1,890 B` / **`718 B`** |
| `/en/tours/` | `83.0 ms` | `220.0 ms` | `280.0 ms` | `147.5 KB` | `1,890 B` / **`718 B`** |
| `/en/tours/highland-loop/` | `51.9 ms` | `164.0 ms` | `251.0 ms` | `145.9 KB` | `1,890 B` / **`718 B`** |
| `/en/blog/packing-guide/` | `54.4 ms` | `184.0 ms` | `247.6 ms` | `145.6 KB` | `1,890 B` / **`718 B`** |
| `/vi/lien-he/` | `47.0 ms` | `212.0 ms` | `312.5 ms` | `234.5 KB` | `1,890 B` / **`718 B`** |

- **Initial transfer:** `145.6 KB – 234.5 KB` (đạt xa ngân sách `<= 1 MB`).
- **Public JS:** **`718 B` gzip** (đạt xa ngân sách `<= 100 KB` gzip).

## 4. Trường hợp thiếu Field Data & Ngoại lệ cần Owner duyệt

1. **Thiếu CWV Field Data (CrUX — LCP / INP / CLS p75):** Website chưa lên production nên chưa có mẫu thực tế từ người dùng. Hiện dùng số đo Chrome mobile lab (`FCP <= 220 ms`, `DOM Complete <= 312.5 ms`, JS `718 B` gzip) làm proxy tạm thời; sẽ chạy lại **Lighthouse CLI mobile (median 3 lần)** trên staging thực tế tại `#36`/`#37` (môi trường local không cài gói `lighthouse` offline).
2. **Backend read `p95 = 661 ms` trên local PHP built-in server:** Con số này đo trên `php -S` không có OPcache, không có PHP-FPM và chưa bật `php artisan optimize` (`config:cache`, `route:cache`, `view:cache`). **Ngoại lệ đề xuất Owner duyệt:** chấp nhận số đo local này cho bước phát triển P5-03 và **bắt buộc đo lại smoke load 5 users + TTFB từ khu vực khách chính trên staging** (với PHP-FPM, OPcache, Brotli/gzip và `php artisan optimize`) tại `#36` trước khi duyệt Go-Live `#38`.
3. **Cấu hình Cloudflare / Shared Host:** Cần Owner xác nhận khi cấu hình production không bật *Cache Everything*, chỉ cache static assets (`/build/*`, `/site-preview/*`) và tôn trọng `Cache-Control: private, no-store` trên `/admin*`, `/en/contact*`, `/vi/lien-he*`, `POST`, preview.

## 5. Bằng chứng kiểm thử tự động
- `vendor/bin/pint --test` (PHP 8.5): **PASS (285 files)**
- SQLite `migrate` → `migrate:rollback --step=1` → `migrate` & PHPUnit: **OK (109 tests, 2407 assertions)**
- MySQL 8.4 `migrate:fresh` → `migrate:rollback --step=1` → `migrate` & PHPUnit: **OK (109 tests, 2407 assertions)**
- Kiểm thử mới: `tests/Feature/PerformanceCacheAndQueryTest.php`
