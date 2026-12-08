# Vietnam Easy Rider

- Cập nhật GitHub Project khi bắt đầu mỗi issue sang In Progress. Khi các tiêu chí nghiệm thu đã đạt và thay đổi đã merge nếu áp dụng, ghi bằng chứng kiểm thử và PR vào issue, đóng issue và xác minh Project chuyển Done. Với phần việc dở dang, giữ In Progress và ghi rõ tiêu chí còn thiếu.
- Bắt đầu từ một GitHub issue. Đọc tiêu chí nghiệm thu, roadmap và đặc tả phát triển v2.0 do Owner cung cấp. Ghi quyết định kỹ thuật đã duyệt trong `docs/DECISIONS.md` khi thực hiện P0.
- Tạo nhánh `<số issue>-<slug-kebab-case>` từ `dev`. Dùng một issue cho mỗi PR và ghi `Refs #<số issue>` trong phần mô tả. Chạy các kiểm tra hiện có cho phạm vi thay đổi và báo lệnh cùng kết quả.
- Laravel, Filament, Blade SSR và Tailwind là stack ứng viên. Dùng stack, DB engine và phiên bản đã được ADR P0 xác nhận. Giữ một ứng dụng và một deployment, dùng các module nghiệp vụ trong cấu trúc Laravel.
- Dùng dữ liệu giả ở local/test. Bảo vệ secrets, nội dung nháp, media private và thông tin khách. Thêm hoặc cập nhật kiểm thử phù hợp với issue và xem xét quyền truy cập, cache, SEO, migration.
- Yêu cầu quyết định của Owner khi thay đổi phạm vi/chi phí hoặc trước khi chạm vào production. Ghi bằng chứng nghiệm thu và các điểm còn chờ vào PR hoặc issue.
