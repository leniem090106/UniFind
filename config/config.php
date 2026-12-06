<?php
/**
 * UniFind - cấu hình. Sửa các giá trị dưới đây cho khớp máy của bạn.
 * XAMPP mặc định: user = root, mật khẩu để trống.
 */
return [
    'db_host' => 'localhost',
    'db_name' => 'unifind',
    'db_user' => 'root',
    'db_pass' => '',

    'timezone'      => 'Asia/Ho_Chi_Minh',
    'debug'         => true,     // true: hiện lỗi chi tiết khi đang làm bài. Đưa lên web thật thì đổi thành false.
    'max_upload_mb' => 3,        // dung lượng ảnh tối đa
    'per_page'      => 12,       // số tin mỗi trang ở trang Tìm đồ
];
