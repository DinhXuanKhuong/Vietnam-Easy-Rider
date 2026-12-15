# Hướng Dẫn Sử Dụng Trang Quản Trị (`/admin`) — Vietnam Easy Rider

Tài liệu hướng dẫn vận hành hàng ngày dành cho **Owner** và **Editor** (Issue `#39` / `[P6-04]`).

---

## 1. Đăng nhập, Bảo mật MFA và Phân quyền

### 1.1 Đăng nhập & Xác thực 2 lớp (MFA)
- Địa chỉ quản trị: `https://<ten-mien>/admin` (luôn có header `X-Robots-Tag: noindex, nofollow`, không xuất hiện trên Google).
- **Bắt buộc bật MFA (Authenticator App)** khi đăng nhập lần đầu với tài khoản `Owner`:
  1. Mở ứng dụng xác thực (Google Authenticator, 1Password, Authy hoặc Microsoft Authenticator).
  2. Quét mã QR hiển thị trên màn hình thiết lập MFA.
  3. Nhập mã 6 chữ số để xác nhận.
  4. **Lưu bộ Recovery Codes** vào trình quản lý mật khẩu (Password Manager) — dùng khi mất điện thoại.
- Không chia sẻ chung tài khoản `Owner`. Khi cần người hỗ trợ nhập bài, tạo tài khoản `Editor` riêng bằng lệnh:
  ```bash
  php artisan site:create-admin --role=editor
  ```

### 1.2 Ma trận phân quyền (`Owner` vs `Editor`)

| Chức năng | Owner | Editor |
| --- | :---: | :---: |
| Tạo / sửa bản nháp (Draft) Tour, Thuê xe, Dạy lái, Bài viết, Trang | Có | Có |
| Xem trước bản nháp (Signed Preview URL) | Có | Có |
| **Xuất bản (Publish) / Lưu trữ (Archive) / Mở lại (Reopen)** | Có | Không |
| Quản lý **Cài đặt trang (Site Settings)** & **Redirects 301** | Có | Không |
| Quản lý **Yêu cầu tư vấn (Inquiries)** & xem thông tin liên hệ khách (PII) | Có | Hạn chế theo phân công |
| Tạo / quản lý tài khoản quản trị & cấu hình hệ thống | Có | Không |

---

## 2. Quy trình quản lý Thư viện Ảnh (Media)

- Vào mục **Media** trong menu trái để tải ảnh mới.
- **Định dạng & giới hạn:** Chỉ nhận JPEG, PNG hoặc WebP thực (≤ 8 MB, ≤ 12 megapixel). Hệ thống tự động nén và sinh 5 kích thước WebP (`240`, `480`, `768`, `1280`, `1600`) để tải nhanh trên mobile.
- **Bắt buộc nhập `Alt text` cho cả Tiếng Anh (EN) và Tiếng Việt (VI)** mô tả ngắn gọn nội dung ảnh — thiếu `alt_text` sẽ bị chặn khi xuất bản Tour/Thuê xe/Bài viết.
- Ảnh của bản nháp chỉ xem được qua tài khoản admin đã đăng nhập + MFA; chỉ ảnh gắn với nội dung đã **Publish** mới hiển thị công khai.

---

## 3. Quy trình quản lý Nội dung Song ngữ (EN / VI)

### 3.1 Tour (`Tours`)
1. Bấm **New Tour**, chọn **Region** (Vùng) và **Category** (Danh mục), nhập số ngày (`duration_days`), số đêm (`duration_nights`), quãng đường (`distance_km`), rồi vào tab **Pricing**. Nhập **2.000.000 VND/ngày** và **80 USD/ngày**, chọn **Per person / day** cho giá tour đã được Owner duyệt. Hai phiên bản hiển thị theo đơn vị tiền của từng ngôn ngữ.
2. Chọn **Cover image** và ảnh **Gallery** từ thư viện Media.
3. Điền đầy đủ tab **English (EN)** và **Tiếng Việt (VI)**: Tiêu đề, Slug, Tóm tắt (`Excerpt`), Mô tả chi tiết, Điểm xuất phát/kết thúc, Bao gồm/Không bao gồm, `Meta title` và `Meta description`.
4. Thêm đầy đủ **Lịch trình từng ngày (Days)** từ Ngày 1 đến ngày cuối (cả EN & VI) và các **Điểm dừng (Stops)** có tọa độ GPS.
5. Bấm **Save** (lưu ở trạng thái `Draft`), sau đó bấm **Preview EN / Preview VI** để kiểm tra giao diện thực tế trước khi công khai.
6. Khi đã hoàn chỉnh, **Owner** bấm **Publish**. Trang công khai, danh sách tour và `sitemap.xml` sẽ tự động cập nhật sau khi xuất bản.

#### Nghiệm thu tour trên staging (Issue #17)

Dùng [trang tạo tour trên staging](https://staging.bmteasyrider.com/admin/tours/create) và tài khoản Owner có MFA. Dùng dữ liệu giả, ví dụ **[UAT #17] Buon Ma Thuot Day Ride** ở EN và **[UAT #17] Một ngày ở Buôn Ma Thuột** ở VI. Chọn **1 ngày, 0 đêm**, một ảnh bìa sẵn có và một mục lịch trình có tiêu đề EN/VI.

1. Lưu bản nháp với nội dung EN và mở **Preview EN**. URL công khai của bản nháp phải trả 404 khi chưa đăng nhập vào trang quản trị.
2. Thử **Publish** khi thiếu nội dung VI. Hệ thống phải giữ trạng thái **Draft** và chỉ rõ mục còn thiếu.
3. Bổ sung bản VI, ảnh bìa, lịch trình và giá. Xem trước cả hai bản, xuất bản, rồi tìm tour trong danh sách và mở hai URL công khai trên staging. Kiểm tra cả giá theo người/ngày và lịch trình.
4. Sửa giá và slug EN. Xác minh giá mới và chuyển hướng 301 từ URL cũ. Chọn **Archive** và kiểm tra tour đã rời danh sách và sitemap, URL chi tiết không còn truy cập được.
5. Ghi kết quả theo AC01–AC05 và các lỗi phát hiện vào [Issue #17](https://github.com/DinhXuanKhuong/Vietnam-Easy-Rider/issues/17). Giữ mật khẩu và mã MFA trong trình quản lý mật khẩu.

### 3.2 Thuê xe (`Rentals`) và Dạy lái (`Lesson Service`)
- **Thuê xe:** Tạo bản nháp, chọn ảnh bìa từ Media, nhập giá thuê/ngày (VND), thông số kỹ thuật song ngữ EN/VI và SEO meta → kiểm tra Preview → Owner bấm **Publish**.
- **Dạy lái:** Chỉnh sửa bản ghi duy nhất trong mục **Lesson Service**, nhập học phí (VND), đơn vị (`Session` / `Course`), nội dung song ngữ EN/VI → Owner bấm **Publish**.

### 3.3 Trang tĩnh (`Pages`), Bài viết (`Articles`), `FAQs` và `Reviews`
- **Trang tĩnh (`Home`, `About`, `Contact`, `Terms`, `Privacy`):** Cập nhật tiêu đề, tóm tắt, nội dung HTML sạch và SEO meta hai ngôn ngữ rồi bấm **Publish**.
- **Bài viết (`Articles` & `Article Categories`):** Soạn bài hướng dẫn song ngữ, gắn **Related Tours / Related Rentals** để tăng liên kết nội bộ SEO, xem trước rồi bấm **Publish**.
- **FAQs:** Nhóm theo `Tours`, `Rentals`, `Lessons`, `Booking`, `General`; bật `Visible` khi nội dung EN/VI đã đầy đủ.
- **Reviews (Đánh giá khách):** **Chỉ nhập đánh giá thật từ khách hàng** và bắt buộc có `source_url` (link Google Maps / TripAdvisor) hoặc `consent_reference` (mã xác nhận đồng ý của khách). Không tự bịa đánh giá.

### 3.4 Sửa Slug, Lưu trữ (`Archive`) và `Redirects`
- Khi đổi `slug` của một Tour/Thuê xe/Bài viết đã xuất bản, hệ thống tự giữ lại slug cũ trong bảng lịch sử để chuyển hướng **301** đúng ngôn ngữ — không làm gãy link đã lên Google.
- Nếu cần chuyển hướng thủ công (ví dụ đổi cấu trúc đường dẫn), dùng mục **Redirects** (chỉ nhận đường dẫn tương đối bắt đầu bằng `/`, tự chặn vòng lặp redirect).
- Khi ngừng khai thác một tour, chọn **Archive** thay vì xóa: tour sẽ tự động biến mất khỏi danh sách công khai & `sitemap.xml` nhưng dữ liệu lịch sử vẫn được giữ an toàn.

### 3.5 Cài đặt trang (`Site Settings`)
- Cập nhật **Brand** (tên thương hiệu, logo, tagline EN/VI), **Contact** (điện thoại, email chính thức, địa chỉ, WhatsApp, Zalo, Instagram, Facebook), **CTA** (nút hành động & ghi chú đặt lịch), **Hero** (ảnh bìa & tiêu đề trang chủ), **Footer**, và **Currency** (tỷ giá quy đổi USD tham khảo).
- Lưu xong cache công khai sẽ tự làm mới ngay lập tức.

---

## 4. Quy trình xử lý Yêu cầu Tư vấn (`Inquiries`)

1. Khi khách gửi biểu mẫu từ `/en/contact`, `/vi/lien-he` hoặc từ trang chi tiết Tour/Thuê xe/Dạy lái:
   - Hệ thống tạo bản ghi kèm mã tham chiếu **`VER-XXXXXX`** và đưa email thông báo vào hàng đợi **Notification Outbox** (gửi qua cron mỗi phút).
2. Vào mục **Inquiries** trong `/admin`:
   - Mở yêu cầu mới ở trạng thái **`New`**, kiểm tra dịch vụ quan tâm, ngày dự kiến, số khách và ghi chú của khách.
   - Phản hồi khách qua email, WhatsApp hoặc Zalo (nên phản hồi trong **24 giờ**), sau đó chuyển trạng thái sang **`Contacted`**.
   - Ghi lại trao đổi quan trọng trong mục **Internal Notes** (chỉ nội bộ admin thấy).
   - Khi chốt lịch hoặc hủy, chuyển trạng thái sang **`Confirmed`**, **`Declined`** hoặc **`Cancelled`**.
3. **Nếu thấy cảnh báo `Delivery Failure` (lỗi gửi email Outbox):**
   - Kiểm tra hộp thư SMTP hoặc báo kỹ thuật chạy `php artisan notifications:dispatch-outbox` và kiểm tra cấu hình SMTP trong `.env`.
   - Liên hệ trực tiếp khách qua WhatsApp/Zalo/SĐT ngay để không lỡ khách.

---

## 5. Checklist SEO nhanh khi đăng nội dung mới (chuẩn `AgriciDaniel/claude-seo`)

- **`Meta title`:** Dài khoảng **50–60 ký tự** (tối đa 65 ký tự), chứa từ khóa chính + địa danh/dịch vụ, khác nhau giữa các trang.
- **`Meta description`:** Dài khoảng **140–160 ký tự** (tối đa 165 ký tự), nêu rõ giá trị/lộ trình và lời kêu gọi hành động tự nhiên.
- **Slug URL:** Chữ thường không dấu, nối bằng dấu `-` (`buon-ma-thuot-to-da-lat-2-days` / `buon-ma-thuot-di-da-lat-2-ngay`), ngắn gọn, không chứa ngày tháng thừa.
- **Ảnh:** Có `alt_text` mô tả tự nhiên cả EN và VI.
- **Liên kết nội bộ:** Bài viết nên gắn 1–3 tour/xe liên quan (`Related Tours` / `Related Rentals`).
