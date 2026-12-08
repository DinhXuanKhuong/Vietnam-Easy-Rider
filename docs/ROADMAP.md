# Kế hoạch phát hành MVP v1.0

Website Vietnam Easy Rider giúp khách tìm tour xe máy, thuê xe, xem dịch vụ dạy lái và gửi yêu cầu bằng tiếng Việt hoặc tiếng Anh. Owner quản trị nội dung, xử lý yêu cầu và xác nhận dịch vụ thủ công trong admin.

## Mốc giao hàng

Ước lượng 32,5 ngày công tập trung cho một lập trình viên có Coding Agent, tính cả kiểm thử, review và vận hành thử. W1 bắt đầu khi Owner có thể chạy discovery. Kịch bản kế hoạch là 8–9 tuần với khoảng 4–5 ngày công mỗi tuần. Chốt lại sau spike P0 và dời các mốc sau nếu hosting, nội dung thật hoặc bản dịch chưa sẵn sàng.

| Mốc | Tuần dự kiến | Ngày công | Điều kiện chuyển pha |
| --- | --- | ---: | --- |
| P0 | W1 | 3 | Bằng chứng host và dependency resolve, ADR PHP/DB, đầu vào và wireframe được xác nhận |
| P1 | W2 | 4,25 | Monolith boot được, CI thực hiện trên đúng DB, SSR song ngữ và admin có policy |
| P2 | W3–4 | 6,5 | Owner nhập, preview, publish và archive Tour qua admin, public SSR và filter hoạt động |
| P3 | W5 | 5 | Rental, Lessons, Blog, FAQ/review, trang và settings qua admin và website |
| P4 | W6 | 4 | Inquiry/Outbox, inbox và SMTP staging kiểm thử được, kể cả lỗi gửi |
| P5 | W7 | 4,25 | SEO song ngữ, accessibility, hiệu năng có số đo và nội dung thật được duyệt |
| P6 | W8–9 | 5,5 | Restore staging, rollback và UAT đạt, Owner duyệt, deploy, smoke và bàn giao |

Chuẩn bị ảnh có quyền, bản dịch và nội dung kinh doanh từ P0 để tránh chặn P5. Đường găng đi qua spike, nền tảng, Tour, tích hợp dịch vụ, inquiry, SEO, restore staging và UAT. Giữ tối đa một issue lập trình đang thực hiện. Trong lúc chờ hệ thống ngoài repo, ưu tiên chuẩn bị nội dung hoặc dữ liệu kiểm thử.

## Backlog và nhánh

Project và Issues là nơi cập nhật thực tế. Bảng dưới là bản kế hoạch khởi tạo. Nhánh chỉ được tạo lúc bắt đầu thay đổi repo. Các issue xác nhận hoặc vận hành có thể hoàn thành bằng bằng chứng trong issue.

| Issue | Kết quả | Tuần | Ngày công | Phụ thuộc trực tiếp | Nhánh nếu cần thay đổi repo |
| --- | --- | --- | ---: | --- | --- |
| P0 · [#1](https://github.com/DinhXuanKhuong/Vietnam-Easy-Rider/issues/1) | Chốt điều kiện triển khai và kiến trúc | W1 | Mốc | — | — |
| P0-01 · [#2](https://github.com/DinhXuanKhuong/Vietnam-Easy-Rider/issues/2) | So sánh và kiểm chứng hosting | W1 | 1 | — | `2-verify-hosting` |
| P0-02 · [#3](https://github.com/DinhXuanKhuong/Vietnam-Easy-Rider/issues/3) | Spike Laravel, Filament và môi trường chạy | W1 | 1,25 | [#2](https://github.com/DinhXuanKhuong/Vietnam-Easy-Rider/issues/2) | `3-spike-laravel-filament` |
| P0-03 · [#4](https://github.com/DinhXuanKhuong/Vietnam-Easy-Rider/issues/4) | Chốt đầu vào kinh doanh, tuyến URL và wireframe | W1 | 0,75 | — | `4-confirm-business-and-design` |
| P1 · [#5](https://github.com/DinhXuanKhuong/Vietnam-Easy-Rider/issues/5) | Dựng nền tảng ứng dụng và CI | W2 | Mốc | [#1](https://github.com/DinhXuanKhuong/Vietnam-Easy-Rider/issues/1) | — |
| P1-01 · [#6](https://github.com/DinhXuanKhuong/Vietnam-Easy-Rider/issues/6) | Dựng cấu trúc repo và bootstrap Laravel | W2 | 1 | [#3](https://github.com/DinhXuanKhuong/Vietnam-Easy-Rider/issues/3) | `6-repo-structure` |
| P1-01a · [#7](https://github.com/DinhXuanKhuong/Vietnam-Easy-Rider/issues/7) | Kiểm tra nhánh và chạy CI từ lockfile | W2 | 0,5 | [#6](https://github.com/DinhXuanKhuong/Vietnam-Easy-Rider/issues/6) | `7-github-actions-ci` |
| P1-02 · [#8](https://github.com/DinhXuanKhuong/Vietnam-Easy-Rider/issues/8) | Xây layout SSR và định tuyến VI/EN | W2 | 1 | [#6](https://github.com/DinhXuanKhuong/Vietnam-Easy-Rider/issues/6), [#4](https://github.com/DinhXuanKhuong/Vietnam-Easy-Rider/issues/4) | `8-localized-ssr-shell` |
| P1-03 · [#9](https://github.com/DinhXuanKhuong/Vietnam-Easy-Rider/issues/9) | Dựng admin Filament, xác thực và phân quyền | W2 | 1 | [#6](https://github.com/DinhXuanKhuong/Vietnam-Easy-Rider/issues/6) | `9-admin-access-and-mfa` |
| P1-04 · [#10](https://github.com/DinhXuanKhuong/Vietnam-Easy-Rider/issues/10) | Tạo nền dữ liệu song ngữ và lifecycle | W2 | 0,75 | [#6](https://github.com/DinhXuanKhuong/Vietnam-Easy-Rider/issues/6) | `10-translation-data-foundation` |
| P2 · [#11](https://github.com/DinhXuanKhuong/Vietnam-Easy-Rider/issues/11) | Quản trị và khám phá tour song ngữ | W3–4 | Mốc | [#5](https://github.com/DinhXuanKhuong/Vietnam-Easy-Rider/issues/5) | — |
| P2-01 · [#12](https://github.com/DinhXuanKhuong/Vietnam-Easy-Rider/issues/12) | Tạo mô hình Tour, vùng, danh mục và lịch trình | W3 | 1 | [#10](https://github.com/DinhXuanKhuong/Vietnam-Easy-Rider/issues/10) | `12-tour-domain-model` |
| P2-02 · [#13](https://github.com/DinhXuanKhuong/Vietnam-Easy-Rider/issues/13) | Quản lý ảnh, biến thể và quyền truy cập | W3 | 1,25 | [#9](https://github.com/DinhXuanKhuong/Vietnam-Easy-Rider/issues/9), [#10](https://github.com/DinhXuanKhuong/Vietnam-Easy-Rider/issues/10) | `13-secure-media-library` |
| P2-02a · [#14](https://github.com/DinhXuanKhuong/Vietnam-Easy-Rider/issues/14) | Tạo Filament Resource tour, ngày và điểm dừng | W3 | 1,25 | [#12](https://github.com/DinhXuanKhuong/Vietnam-Easy-Rider/issues/12), [#13](https://github.com/DinhXuanKhuong/Vietnam-Easy-Rider/issues/13) | `14-tour-filament-resource` |
| P2-03 · [#15](https://github.com/DinhXuanKhuong/Vietnam-Easy-Rider/issues/15) | Thực hiện publish, preview, archive và lịch sử slug | W4 | 1,25 | [#14](https://github.com/DinhXuanKhuong/Vietnam-Easy-Rider/issues/14) | `15-publish-preview-and-slug-history` |
| P2-04 · [#16](https://github.com/DinhXuanKhuong/Vietnam-Easy-Rider/issues/16) | Xây danh sách, chi tiết và bản đồ nhẹ cho tour | W4 | 1,25 | [#15](https://github.com/DinhXuanKhuong/Vietnam-Easy-Rider/issues/15), [#8](https://github.com/DinhXuanKhuong/Vietnam-Easy-Rider/issues/8) | `16-public-tour-experience` |
| P2-05 · [#17](https://github.com/DinhXuanKhuong/Vietnam-Easy-Rider/issues/17) | Nghiệm thu nhập và xuất bản tour qua admin | W4 | 0,5 | [#16](https://github.com/DinhXuanKhuong/Vietnam-Easy-Rider/issues/16) | `17-tour-owner-acceptance` |
| P3 · [#18](https://github.com/DinhXuanKhuong/Vietnam-Easy-Rider/issues/18) | Ra mắt module thuê xe, dạy lái và nội dung | W5 | Mốc | [#11](https://github.com/DinhXuanKhuong/Vietnam-Easy-Rider/issues/11) | — |
| P3-01 · [#19](https://github.com/DinhXuanKhuong/Vietnam-Easy-Rider/issues/19) | CRUD và danh mục thuê xe | W5 | 1 | [#11](https://github.com/DinhXuanKhuong/Vietnam-Easy-Rider/issues/11), [#10](https://github.com/DinhXuanKhuong/Vietnam-Easy-Rider/issues/10) | `19-rental-catalog` |
| P3-02 · [#20](https://github.com/DinhXuanKhuong/Vietnam-Easy-Rider/issues/20) | Trang và cấu hình dịch vụ dạy lái | W5 | 0,5 | [#11](https://github.com/DinhXuanKhuong/Vietnam-Easy-Rider/issues/11), [#10](https://github.com/DinhXuanKhuong/Vietnam-Easy-Rider/issues/10) | `20-riding-lessons-service` |
| P3-03 · [#21](https://github.com/DinhXuanKhuong/Vietnam-Easy-Rider/issues/21) | Blog và phân loại bài viết trong Filament | W5 | 1,25 | [#11](https://github.com/DinhXuanKhuong/Vietnam-Easy-Rider/issues/11), [#10](https://github.com/DinhXuanKhuong/Vietnam-Easy-Rider/issues/10) | `21-editorial-content` |
| P3-03a · [#22](https://github.com/DinhXuanKhuong/Vietnam-Easy-Rider/issues/22) | Quản trị FAQ, review, pages và site settings | W5 | 1 | [#11](https://github.com/DinhXuanKhuong/Vietnam-Easy-Rider/issues/11), [#9](https://github.com/DinhXuanKhuong/Vietnam-Easy-Rider/issues/9) | `22-faq-reviews-and-settings` |
| P3-04 · [#23](https://github.com/DinhXuanKhuong/Vietnam-Easy-Rider/issues/23) | Home, trang thương hiệu và tìm kiếm nội bộ | W5 | 1,25 | [#19](https://github.com/DinhXuanKhuong/Vietnam-Easy-Rider/issues/19), [#20](https://github.com/DinhXuanKhuong/Vietnam-Easy-Rider/issues/20), [#21](https://github.com/DinhXuanKhuong/Vietnam-Easy-Rider/issues/21), [#22](https://github.com/DinhXuanKhuong/Vietnam-Easy-Rider/issues/22), [#8](https://github.com/DinhXuanKhuong/Vietnam-Easy-Rider/issues/8) | `23-public-pages-and-search` |
| P4 · [#24](https://github.com/DinhXuanKhuong/Vietnam-Easy-Rider/issues/24) | Gửi và xử lý yêu cầu từ khách | W6 | Mốc | [#18](https://github.com/DinhXuanKhuong/Vietnam-Easy-Rider/issues/18) | — |
| P4-01 · [#25](https://github.com/DinhXuanKhuong/Vietnam-Easy-Rider/issues/25) | Lưu inquiry, idempotency và outbox | W6 | 1,25 | [#18](https://github.com/DinhXuanKhuong/Vietnam-Easy-Rider/issues/18), [#9](https://github.com/DinhXuanKhuong/Vietnam-Easy-Rider/issues/9) | `25-inquiry-submission` |
| P4-02 · [#26](https://github.com/DinhXuanKhuong/Vietnam-Easy-Rider/issues/26) | Xây inbox và vòng đời xử lý inquiry | W6 | 1 | [#25](https://github.com/DinhXuanKhuong/Vietnam-Easy-Rider/issues/25) | `26-admin-inquiry-inbox` |
| P4-03 · [#27](https://github.com/DinhXuanKhuong/Vietnam-Easy-Rider/issues/27) | Gửi thông báo qua outbox, SMTP và cron bounded | W6 | 1 | [#25](https://github.com/DinhXuanKhuong/Vietnam-Easy-Rider/issues/25) | `27-smtp-notification-worker` |
| P4-04 · [#28](https://github.com/DinhXuanKhuong/Vietnam-Easy-Rider/issues/28) | Tích hợp CTA trực tiếp và nghiệm thu luồng inquiry | W6 | 0,75 | [#26](https://github.com/DinhXuanKhuong/Vietnam-Easy-Rider/issues/26), [#27](https://github.com/DinhXuanKhuong/Vietnam-Easy-Rider/issues/27), [#23](https://github.com/DinhXuanKhuong/Vietnam-Easy-Rider/issues/23) | `28-direct-contact-and-inquiry-smoke` |
| P5 · [#29](https://github.com/DinhXuanKhuong/Vietnam-Easy-Rider/issues/29) | Hoàn thiện SEO, UX, hiệu năng và nội dung | W7 | Mốc | [#24](https://github.com/DinhXuanKhuong/Vietnam-Easy-Rider/issues/24) | — |
| P5-01 · [#30](https://github.com/DinhXuanKhuong/Vietnam-Easy-Rider/issues/30) | SEO Head, sitemap, robots và redirects | W7 | 1,25 | [#24](https://github.com/DinhXuanKhuong/Vietnam-Easy-Rider/issues/24), [#15](https://github.com/DinhXuanKhuong/Vietnam-Easy-Rider/issues/15) | `30-seo-discovery-and-redirects` |
| P5-02 · [#31](https://github.com/DinhXuanKhuong/Vietnam-Easy-Rider/issues/31) | Kiểm tra accessibility, nội liên kết và assets | W7 | 1 | [#30](https://github.com/DinhXuanKhuong/Vietnam-Easy-Rider/issues/30) | `31-accessibility-and-asset-audit` |
| P5-03 · [#32](https://github.com/DinhXuanKhuong/Vietnam-Easy-Rider/issues/32) | Đo hiệu năng và tối ưu cache/query | W7 | 1 | [#30](https://github.com/DinhXuanKhuong/Vietnam-Easy-Rider/issues/30), [#31](https://github.com/DinhXuanKhuong/Vietnam-Easy-Rider/issues/31) | `32-cache-and-performance-budget` |
| P5-04 · [#33](https://github.com/DinhXuanKhuong/Vietnam-Easy-Rider/issues/33) | Nhập và kiểm nội dung thật VI/EN | W7 | 1 | [#4](https://github.com/DinhXuanKhuong/Vietnam-Easy-Rider/issues/4), [#18](https://github.com/DinhXuanKhuong/Vietnam-Easy-Rider/issues/18), [#30](https://github.com/DinhXuanKhuong/Vietnam-Easy-Rider/issues/30) | `33-approved-content-loading` |
| P6 · [#34](https://github.com/DinhXuanKhuong/Vietnam-Easy-Rider/issues/34) | Kiểm chứng staging, phát hành và bàn giao vận hành | W8+ | Mốc | [#29](https://github.com/DinhXuanKhuong/Vietnam-Easy-Rider/issues/29) | — |
| P6-01 · [#35](https://github.com/DinhXuanKhuong/Vietnam-Easy-Rider/issues/35) | Kiểm bảo mật, dữ liệu và cấu hình production | W8+ | 1,25 | [#29](https://github.com/DinhXuanKhuong/Vietnam-Easy-Rider/issues/29), [#28](https://github.com/DinhXuanKhuong/Vietnam-Easy-Rider/issues/28) | `35-production-hardening` |
| P6-02 · [#36](https://github.com/DinhXuanKhuong/Vietnam-Easy-Rider/issues/36) | Dựng staging, artifact, backup và rollback | W8+ | 1,5 | [#35](https://github.com/DinhXuanKhuong/Vietnam-Easy-Rider/issues/35), [#3](https://github.com/DinhXuanKhuong/Vietnam-Easy-Rider/issues/3) | `36-staging-restore-and-release-runbook` |
| P6-03a · [#37](https://github.com/DinhXuanKhuong/Vietnam-Easy-Rider/issues/37) | Owner UAT và duyệt phát hành trên staging | W8+ | 1 | [#36](https://github.com/DinhXuanKhuong/Vietnam-Easy-Rider/issues/36), [#33](https://github.com/DinhXuanKhuong/Vietnam-Easy-Rider/issues/33) | `37-owner-staging-uat` |
| P6-03 · [#38](https://github.com/DinhXuanKhuong/Vietnam-Easy-Rider/issues/38) | Phát hành v1.0, DNS/SSL và smoke production | W8+ | 1 | [#37](https://github.com/DinhXuanKhuong/Vietnam-Easy-Rider/issues/37) | `38-production-release` |
| P6-04 · [#39](https://github.com/DinhXuanKhuong/Vietnam-Easy-Rider/issues/39) | Bàn giao admin và lịch bảo trì | W8+ | 0,75 | [#38](https://github.com/DinhXuanKhuong/Vietnam-Easy-Rider/issues/38) | `39-admin-handover-and-maintenance` |

## Từ máy phát triển đến production

1. P0 xác minh khả năng chạy của Laravel, Filament, PHP và DB theo đặc tả. Chốt hosting dựa trên giá gia hạn, document root, cron, SMTP, storage và backup. Owner quyết định nhà cung cấp, ngân sách và dữ liệu công khai.
2. Tạo nhánh theo issue từ `dev`, mở PR về `dev`, ghi `Refs #ID`, chạy lint/test/build và lưu bằng chứng nghiệm thu. Owner điều phối Coding Agent theo từng issue, xem diff và xác nhận kết quả trước khi merge. Đóng task sau khi nghiệm thu thay đổi đã tích hợp.
3. Tạo artifact tái lập được từ CI và triển khai staging có DB riêng, auth và noindex. Kiểm hai locale, phân quyền, inquiry, SMTP/cron, restore backup và rollback. Owner nghiệm thu nội dung và duyệt phát hành.
4. Sau duyệt, mở PR `dev` → `main`, tạo tag phát hành đúng commit và triển khai artifact. Trước migration kiểm tra backup, cấu hình và khả năng tương thích. Dùng web root `public/`, lưu môi trường và media bền vững tách theo release.
5. Smoke test home VI/EN, tour, form, admin, cron/SMTP, canonical, sitemap/robots, 404 và HTTPS. Xác minh Search Console và gửi sitemap. Nếu lỗi code, quay về artifact trước và chạy lại smoke. Nếu cần khôi phục DB, kiểm kê inquiry phát sinh và chờ quyết định của Owner.
6. Bàn giao hướng dẫn admin và quyền repo/domain/host. Theo dõi inquiry, failed jobs và lỗi theo tuần. Kiểm tra quota, uptime, SEO, bản vá và backup mỗi tháng. Diễn tập khôi phục theo quý.

## Tiêu chí hoàn thành

- Công việc và nghiệm thu khớp issue, có bằng chứng kiểm thử và review phạm vi ảnh hưởng.
- CI xanh, PR đã tích hợp vào đúng nhánh và tài liệu thay đổi cùng code khi cần.
- Mọi migration hoặc thay đổi vận hành có hướng dẫn triển khai và cách khôi phục phù hợp.

[GitHub Project](https://github.com/users/DinhXuanKhuong/projects/4) · [GitHub Issues](https://github.com/DinhXuanKhuong/Vietnam-Easy-Rider/issues)
