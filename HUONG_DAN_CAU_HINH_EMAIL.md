# Hướng dẫn cấu hình Email Gmail để gửi email thật

## Bước 1: Tạo App Password cho Gmail

1. Đăng nhập Gmail → **Quản lý tài khoản Google**
2. Vào **Bảo mật** → Bật **Xác minh 2 bước** (nếu chưa bật)
3. Tìm **Mật khẩu ứng dụng** → Tạo mới
4. Chọn **Ứng dụng**: "Thư" và **Thiết bị**: "Máy tính Windows" (hoặc tùy chọn)
5. **Sao chép mật khẩu 16 ký tự** (ví dụ: `abcd efgh ijkl mnop`)

## Bước 2: Cập nhật file .env

Mở file `.env` trong thư mục gốc project và thêm/sửa các dòng sau:

```env
MAIL_MAILER=smtp
MAIL_HOST=smtp.gmail.com
MAIL_PORT=587
MAIL_USERNAME=your-email@gmail.com
MAIL_PASSWORD=your-16-char-app-password
MAIL_ENCRYPTION=tls
MAIL_FROM_ADDRESS=your-email@gmail.com
MAIL_FROM_NAME="Phòng Khảo thí"
```

**Lưu ý:**
- `MAIL_USERNAME`: Email Gmail của bạn (ví dụ: `phongkhaothi@gmail.com`)
- `MAIL_PASSWORD`: Mật khẩu ứng dụng 16 ký tự (KHÔNG phải mật khẩu Gmail thường)
- `MAIL_FROM_ADDRESS`: Cùng email với MAIL_USERNAME
- `MAIL_FROM_NAME`: Tên hiển thị khi gửi email

## Bước 3: Xóa cache config

Chạy lệnh sau trong terminal:

```bash
php artisan config:clear
php artisan cache:clear
```

## Bước 4: Test gửi email

1. Vào trang **Lịch gác thi**
2. Chọn các ca thi có giảng viên đã được phân công
3. Bấm nút **"Gửi email cho X ca thi"**
4. Kiểm tra hộp thư đến của giảng viên (có thể vào thư mục Spam nếu không thấy)

## Xử lý lỗi thường gặp

### Lỗi: "Could not authenticate"
- Kiểm tra lại App Password (16 ký tự, không có khoảng trắng)
- Đảm bảo đã bật Xác minh 2 bước

### Lỗi: "Connection timeout"
- Kiểm tra firewall/antivirus có chặn port 587 không
- Thử đổi `MAIL_PORT=465` và `MAIL_ENCRYPTION=ssl`

### Email vào Spam
- Kiểm tra SPF/DKIM records của domain (nếu dùng domain riêng)
- Hoặc dùng email Gmail cá nhân để test trước

## Kiểm tra log

Nếu vẫn không gửi được, xem log tại:
- `storage/logs/laravel.log` - tìm dòng có "Lỗi gửi email"


