# UniFind – Hệ thống tìm đồ thất lạc trong trường

PHP thuần + MySQL (XAMPP). Không dùng framework.

## 1. Cài đặt (XAMPP)
1. Chép thư mục `UniFind` vào `D:\xampp\htdocs\` (hoặc `C:\xampp\htdocs\`).
2. Mở **XAMPP Control Panel**, bật **Apache** và **MySQL**.
3. Vào http://localhost/phpmyadmin → tab **Nhập (Import)** → chọn file `database/unifind.sql` → **Thực hiện**.
   (File tự tạo CSDL `unifind`, các bảng và dữ liệu mẫu.)
4. Nếu MySQL của bạn có mật khẩu root, sửa `config/config.php` (`db_pass`).
5. Mở http://localhost/UniFind/

### Tài khoản mẫu
| Vai trò | Tên đăng nhập | Mật khẩu |
|---|---|---|
| Quản trị | `admin` | `Admin@123` |
| Sinh viên | `minh` | `Matkhau123` |

Sau khi chạy được, **hãy đổi mật khẩu admin** (đăng nhập admin → menu tài khoản → Hồ sơ cá nhân).

### Chạy bằng VS Code (không cần Apache, vẫn cần MySQL)
```
& "D:\xampp\php\php.exe" -S localhost:8000
```
rồi mở http://localhost:8000/

## 2. Cấu trúc thư mục
```
UniFind/
├── index.php        vào web -> tự chuyển về đăng nhập / trang chủ
├── auth/            login.php, register.php, logout.php
├── user/            index.php (trang chủ), search.php, detail.php, post.php, my-items.php, profile.php
├── admin/           index.php (tổng quan), posts.php, users.php, reports.php   (chỉ quản trị viên)
├── includes/        init.php, functions.php, header/footer, icons.php  (dùng chung, bị chặn truy cập từ web)
├── config/          config.php (thông tin MySQL...)
├── database/        unifind.sql
├── assets/          css/ (style_chung.css dùng chung + css riêng từng trang), js/, img/
└── uploads/         ảnh người dùng đăng (tự tạo tên ngẫu nhiên)
```
Đổi màu cả website: sửa các biến ở đầu `assets/css/style_chung.css`.

## 3. Chức năng
**Sinh viên:** đăng ký / đăng nhập · trang chủ + tìm kiếm · tìm đồ có lọc (loại, danh mục, địa điểm, thời gian) ·
đăng tin mất đồ / nhặt được (có ảnh) · gửi yêu cầu nhận lại đồ · chủ tin chấp nhận / từ chối (chấp nhận mới hiện thông tin liên hệ) ·
đánh dấu đã trao trả / đóng / xóa tin · báo cáo tin vi phạm · hồ sơ cá nhân, đổi mật khẩu.

**Quản trị:** thống kê + biểu đồ 7 ngày · ẩn / hiện / xóa tin · khóa / mở khóa người dùng · xử lý báo cáo.

## 4. Bảo mật đã làm
- Mật khẩu băm bằng `password_hash` (bcrypt), không lưu mật khẩu thô.
- Mọi truy vấn dùng prepared statement (chống SQL injection); mọi dữ liệu in ra đều qua `e()` (chống XSS).
- CSRF token cho mọi form POST; đăng xuất chỉ bằng POST.
- Phiên đăng nhập: cookie HttpOnly + SameSite, đổi mã phiên sau khi đăng nhập, tự hết hạn sau 2 giờ không hoạt động.
- Sai mật khẩu 5 lần trong 15 phút thì tạm khóa đăng nhập; không tiết lộ tài khoản nào tồn tại.
- Khu `admin/`: người không phải quản trị nhận đúng trang 404 như đường dẫn không tồn tại. Quyền được kiểm tra lại từ CSDL ở mỗi lần tải trang (bị khóa là mất quyền ngay).
- Upload ảnh: kiểm tra loại tệp thật bằng nội dung, giới hạn dung lượng, vẽ lại ảnh bằng GD (loại bỏ mã độc ẩn), đặt tên ngẫu nhiên, thư mục `uploads/` chặn chạy PHP.
- Header bảo mật (CSP, X-Frame-Options, nosniff...). Thư mục `includes/`, `config/`, `database/` bị chặn truy cập trực tiếp bằng `.htaccess`.
- Muốn giấu thêm đường dẫn quản trị: đổi tên thư mục `admin/` thành tên khó đoán (các link trong code dùng `url('admin/...')`; chỉ cần thay chữ `admin/` trong `includes/admin_header.php`, `includes/header.php`, `auth/login.php` và các file trong thư mục đó).

## 5. Chưa làm (cố ý bỏ cho gọn)
Xác thực email (PHPMailer), quên mật khẩu, sửa tin đã đăng, nhiều ảnh cho một tin, nhắn tin trong web.

## 6. Khi đưa lên web thật
Đặt `'debug' => false` trong `config/config.php`, dùng HTTPS, đổi mật khẩu admin, đặt mật khẩu cho MySQL.
