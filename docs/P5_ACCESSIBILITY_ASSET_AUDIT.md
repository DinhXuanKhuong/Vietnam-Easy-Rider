# P5-02 Accessibility, Internal Links & Asset Audit

Checklist và kết quả kiểm tra cho issue **`#31` (`[P5-02] Kiểm tra accessibility, nội liên kết và assets`)**, bám sát đặc tả v2.0 (`§4`, `§9`, `§10`, `AC13`) và các nguyên tắc kỹ thuật SEO từ [AgriciDaniel/claude-seo](https://github.com/AgriciDaniel/claude-seo).

## 1. Lỗi phát hiện và đã khắc phục

| Hạng mục | Lỗi phát hiện trước khi sửa | Khắc phục đã áp dụng |
| --- | --- | --- |
| **SEO / Duplicate robots meta** | 4 shell sinh tĩnh (`tour-shell`, `rental-shell`, `lesson-shell`, `article-shell`) còn giữ `<meta name="robots" content="noindex, nofollow">` trước `@include('site.seo-head')`, khiến Googlebot gặp directive xung đột khi bật `SEO_ALLOW_INDEXING=true`. | Chuyển toàn bộ 7 view động (`tour-catalog`, `tour-detail`, `rental-catalog`, `rental-detail`, `lesson-detail`, `article-catalog`, `article-detail`) sang dùng chung `resources/views/site/layout.blade.php` và cập nhật `scripts/build-site.mjs` xóa `<meta name="robots">` trùng ở shell fallback. |
| **Internal linking & Orphan pages** | Các trang Tour, Rental, Lesson, Blog dùng shell tĩnh cũ nên thiếu link `Search` trên header và thiếu link `Reviews`, `FAQ`, `Terms`, `Privacy`, `Search` ở footer; trang bài viết không có CTA chuyển tiếp khi chưa gắn tour liên quan. | Hợp nhất toàn bộ trang động qua `site.layout` (header + footer đầy đủ, live `SiteSettings`, `rel="noopener noreferrer"`), bổ sung khối CTA nội bộ (Tours + Contact) trên `article-detail.blade.php`, và thêm bài test BFS crawler kiểm 100% URL trong `/sitemap.xml` đều truy cập được từ `/en/` và `/vi/`. |
| **WCAG AA Contrast trên Home Hero** | `home.blade.php` dùng `.hero` nền `--forest` (`#263d32`) nhưng kế thừa `.section-intro p` (`#52564c`, tỷ lệ **1.56:1**) và `.text-link`/`.meta` (`#914b32`, tỷ lệ **1.81:1**). | Tách class `.hero-live` với chữ trắng `#ffffff` (**11.69:1**), eyebrow/meta màu kem `#f3e6d0` (**> 9.5:1**), nút `.button` trắng trên `--terracotta` (**6.45:1**) và link phụ trắng gạch chân (**11.69:1**). |
| **Responsive images (`srcset`/`sizes`/`fetchpriority`)** | `tour-image.blade.php` chỉ xuất 1 URL `src` (thiếu `srcset`, `sizes`, `fetchpriority="high"` cho ảnh hero/cover); ảnh hero trên `home.blade.php` thiếu `width`/`height`/`srcset`. | Cập nhật `tour-image.blade.php` xuất đầy đủ `srcset` từ các biến thể WebP của `StoreMedia`, `sizes` phù hợp card/full, `width`/`height`, `decoding="async"`, `loading="eager" fetchpriority="high"` cho hero/cover và `loading="lazy"` cho ảnh dưới fold. Ảnh fallback hero dùng `<picture>` (`640×427` mobile / `900×600` desktop). |
| **Render-blocking CSS `@import`** | `public/site-preview/style.css` dùng `@import url('https://fonts.googleapis.com/...')` gây chặn render và trì hoãn tải font tiếng Việt (`Be Vietnam Pro`, `Lora`). | Gỡ `@import` trong `scripts/build-site.mjs`, chuyển sang `<link rel="preconnect">` + `<link rel="stylesheet">` trực tiếp trong `<head>` của `layout.blade.php` và các trang sinh tĩnh. |
| **Reduced motion (`§4.1`)** | Thiếu media query `@media (prefers-reduced-motion: reduce)` trong CSS public. | Bổ sung `@media (prefers-reduced-motion: reduce)` tắt smooth scroll và rút gọn mọi transition/animation về `0.01ms`. |
| **Heading hierarchy & ARIA** | Card trên Home và Related sections dùng `<h2>` ngang hàng với `<h2>` của section cha; `direct-contact-cta.blade.php` gắn `aria-label` lên `<div>` không có role; `tour-detail.blade.php` dùng `rel="noreferrer"` thiếu `noopener`. | Cho phép truyền `$headingTag` (`h2` ở catalog, `h3` dưới `<h2>` ở Home/Related), đổi `direct-contact-cta` sang `<section aria-label="...">`, chuẩn hóa `rel="noopener noreferrer"`, bọc ảnh cover/day/gallery tour trong `.photo` tránh méo tỷ lệ. |
| **Form accessibility & Responsive Contact** | Input lỗi trên `inquiry.blade.php` chưa gắn `aria-invalid="true"` và `aria-describedby` trỏ tới thông báo lỗi; `.contact-layout` thiếu grid responsive. | Gắn `id="error-<field>"` cho từng thông báo lỗi, nối `aria-invalid="true"` + `aria-describedby="error-<field>"` trên mọi control lỗi, thêm style nổi bật `.form-status`/`.form-alert` và grid responsive `.contact-layout`. |

## 2. Kiểm tra Responsive (320px–1440px), Keyboard & Form bằng Chrome Headless

Chạy kiểm thử trực tiếp trên Google Chrome headless (dữ liệu mẫu `LocalFixtureSeeder` + tour song ngữ EN/VI) ở 3 kích thước `320×800`, `768×1024`, `1440×900` (tổng 21 tổ hợp route × viewport):

| Route | `320×800` (`scrollWidth / innerWidth`) | `768×1024` | `1440×900` | `lang` | `<h1>` | Skip link | `meta[name=robots]` |
| --- | --- | --- | --- | --- | --- | --- | --- |
| `/en/` | `320 / 320` (no overflow) | `753 / 768` | `1425 / 1440` | `en` | 1 | Có | 1 |
| `/vi/` | `320 / 320` (no overflow) | `753 / 768` | `1425 / 1440` | `vi` | 1 | Có | 1 |
| `/en/tours/` | `320 / 320` (no overflow) | `753 / 768` | `1425 / 1440` | `en` | 1 | Có | 1 |
| `/en/tours/highland-loop/` | `320 / 320` (no overflow) | `753 / 768` | `1425 / 1440` | `en` | 1 | Có | 1 |
| `/vi/lien-he/` | `320 / 320` (no overflow) | `753 / 768` | `1425 / 1440` | `vi` | 1 | Có | 1 |
| `/en/faq/` | `320 / 320` (no overflow) | `753 / 768` | `1425 / 1440` | `en` | 1 | Có | 1 |
| `/en/search/?q=Highland` | `320 / 320` (no overflow) | `753 / 768` | `1425 / 1440` | `en` | 1 | Có | 1 |

- **Keyboard & Focus:** Mobile `<details class="mobile">` đóng khi nhấn `Escape` và trả focus về `<summary>` (`closedOnEscape: true`, `focusReturnedToSummary: true`); `:focus-visible` hiển thị viền `3px solid` rõ trên mọi thành phần tương tác.
- **Form Labels & Error Binding:** 9/9 trường hiển thị trên `#live-inquiry` đều được bọc `<label>` tường minh; submit thiếu dữ liệu xuất `role="alert"` và nối `aria-invalid="true"` + `aria-describedby="error-*"`.
- **Dấu tiếng Việt:** Font `Lora` + `Be Vietnam Pro` hiển thị đầy đủ dấu tiếng Việt (`Buôn Ma Thuột`, `Tây Nguyên`, `Tour có hướng dẫn`, `Liên hệ`) không vỡ nét hay tràn khung tại `320px`.

## 3. Tương phản màu (WCAG 2.1 AA)

| Cặp màu | Tỷ lệ tương phản | Trạng thái |
| --- | --- | --- |
| `--ink` (`#252822`) trên `--ivory` (`#f5f1e8`) | **13.26:1** | Đạt AAA |
| `--ink` (`#252822`) trên `--paper` (`#fffdf7`) | **14.69:1** | Đạt AAA |
| `--forest` (`#263d32`) trên `--ivory` (`#f5f1e8`) | **10.37:1** | Đạt AAA |
| `--muted` (`#52564c`) trên `--ivory` (`#f5f1e8`) | **6.67:1** | Đạt AA |
| `--terracotta` (`#914b32`) trên `--ivory` (`#f5f1e8`) | **5.72:1** | Đạt AA |
| `--white` (`#ffffff`) trên `--terracotta` (`#914b32`) | **6.45:1** | Đạt AA |
| `--white` (`#ffffff`) trên `--forest` (`#263d32`) | **11.69:1** | Đạt AAA |
| `#f3e6d0` trên `--forest` (`#263d32`) (hero eyebrow/meta) | **9.74:1** | Đạt AAA |

## 4. Ngân sách Assets & Kiểm thử tự động

- **Public JS (`public/site-preview/preview.js`, `defer`):** `1,890 B` thô / **`718 B` gzip** (ngân sách `<= 100 KB` gzip — đạt xa giới hạn).
- **Public CSS (`public/site-preview/style.css`):** `15,752 B` thô / **`4,023 B` gzip**, không còn `@import` chặn render.
- **Kiểm thử tự động:** `tests/Feature/AccessibilityAndAssetAuditTest.php` xác minh zero orphan pages so với `/sitemap.xml`, zero 404 nội bộ, zero rò draft, zero duplicate `meta[name=robots]`, heading hierarchy, `srcset`/`sizes`/`fetchpriority`/`loading`, `prefers-reduced-motion`, ngân sách JS và `aria-invalid`/`aria-describedby` trên form liên hệ.
- **Bằng chứng xác minh:** `npm run build` PASS, `vendor/bin/pint --test` (281 files) PASS, SQLite & MySQL 8.4 PHPUnit `OK (107 tests, 2361 assertions)`.
