# Vietnam Easy Rider

Website song ngữ cho tour xe máy, thuê xe, dạy lái và gửi yêu cầu liên hệ. Quản trị viên cập nhật nội dung và xử lý yêu cầu qua trang admin.

## Bố cục repository

| Thư mục | Vai trò |
| --- | --- |
| `app/` | Backend Laravel và Filament theo ADR P0 |
| `database/` | Migrations và fixtures |
| `routes/` | Web routes và scheduler |
| `resources/views/` | Frontend Blade SSR |
| `tests/Feature/` | Kiểm thử nghiệp vụ từ HTTP, admin và queue |
| `docs/` | Roadmap, quyết định kỹ thuật và hướng dẫn vận hành |
| `.github/` | Kiểm tra quy ước nhánh và mẫu PR |

Bootstrap framework, dependency và cấu hình chạy local nằm trong [issue #6](https://github.com/DinhXuanKhuong/Vietnam-Easy-Rider/issues/6), sau khi [spike #3](https://github.com/DinhXuanKhuong/Vietnam-Easy-Rider/issues/3) xác nhận stack.

## Quy trình phát triển

Tạo một nhánh `<số issue>-<ten-task>` từ `dev` cho mỗi phần việc có code. Mở PR về `dev`, ghi `Refs #<số issue>` và kiểm tra tiêu chí nghiệm thu. Phát hành qua PR từ `dev` vào `main` sau khi staging và Owner UAT đạt.

[GitHub Project](https://github.com/users/DinhXuanKhuong/projects/4) · [Roadmap MVP](docs/ROADMAP.md) · [Hướng dẫn Coding Agent](AGENTS.md)
