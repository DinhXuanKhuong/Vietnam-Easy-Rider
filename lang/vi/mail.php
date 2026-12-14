<?php

return [
    'admin_new_inquiry' => [
        'subject' => '[:reference] Yêu cầu mới: :service',
        'heading' => 'Có yêu cầu mới từ khách hàng',
        'intro' => 'Một yêu cầu mới đã được lưu trong hộp thư quản trị Vietnam Easy Rider.',
        'fields' => [
            'reference' => 'Mã tham chiếu',
            'service' => 'Dịch vụ',
            'item' => 'Mục đã chọn',
            'reference_price' => 'Giá tham khảo (VND)',
            'language' => 'Ngôn ngữ',
            'guest_name' => 'Tên khách hàng',
            'email' => 'Email',
            'phone' => 'Số điện thoại',
            'dates' => 'Ngày dự kiến',
            'party_size' => 'Số lượng khách',
            'message' => 'Nội dung yêu cầu',
            'submitted_at' => 'Thời điểm gửi',
        ],
        'admin_cta' => 'Mở trong hộp thư quản trị',
        'reply_guest' => 'Gửi email cho khách',
        'footer_note' => 'Bạn có thể cập nhật trạng thái và ghi chú nội bộ trong trang quản trị.',
    ],
    'guest_acknowledgement' => [
        'subject' => '[:reference] Vietnam Easy Rider đã tiếp nhận yêu cầu của bạn',
        'greeting' => 'Xin chào :name,',
        'received_line' => 'Cảm ơn bạn đã liên hệ với Vietnam Easy Rider. Chúng tôi đã tiếp nhận yêu cầu và sẽ phản hồi bạn trong thời gian sớm nhất.',
        'not_confirmed_notice' => 'Lưu ý: Email này chỉ xác nhận chúng tôi đã tiếp nhận yêu cầu của bạn, chưa phải xác nhận đặt chỗ chính thức.',
        'summary_heading' => 'Tóm tắt yêu cầu của bạn',
        'fields' => [
            'reference' => 'Mã tham chiếu',
            'service' => 'Dịch vụ',
            'item' => 'Mục đã chọn',
            'dates' => 'Ngày dự kiến',
            'party_size' => 'Số lượng khách',
        ],
        'next_steps' => 'Vui lòng giữ mã tham chiếu này khi trả lời email hoặc nhắn tin qua Zalo/WhatsApp.',
        'signoff' => 'Trân trọng, Vietnam Easy Rider',
    ],
    'demo' => [
        'subject' => '[:env] Kiểm tra SMTP Vietnam Easy Rider',
        'heading' => 'Email kiểm tra cấu hình SMTP Vietnam Easy Rider',
        'body' => 'Email mẫu này dùng để xác minh kết nối SMTP, địa chỉ From và cấu hình SPF/DKIM/DMARC cho môi trường :env. Không có dữ liệu khách thật nào được sử dụng.',
    ],
];
