# 7. Yêu cầu phi chức năng

| Mã | Nhóm | Yêu cầu | Cách đáp ứng |
|---|---|---|---|
| NFR-01 | Bảo mật | Mỗi vai trò chỉ truy cập màn hình và dữ liệu của mình | Middleware `role`, kiểm tra chủ sở hữu ở service; test phân quyền |
| NFR-02 | Bảo mật | Mật khẩu không lưu dạng rõ; tối thiểu 8 ký tự | Hash bcrypt của Laravel |
| NFR-03 | Bảo mật | Chống dò mật khẩu và lạm dụng API | Giới hạn 10 lần đăng nhập / phút, API công khai 60 yêu cầu / phút |
| NFR-04 | Bảo mật | API dùng token, thu hồi được | Laravel Sanctum, `DELETE /api/tokens/current` |
| NFR-05 | Riêng tư | Tra cứu công khai không lộ thông tin cá nhân | BR-40 |
| NFR-06 | Toàn vẹn | Hai người không cùng xử lý một đơn / túi / chuyến | Transaction + `lockForUpdate` (BR-38) |
| NFR-07 | Truy vết | Mọi thay đổi trạng thái có lịch sử, biết ai làm, ở đâu, lúc nào | `shipment_events` (BR-39) |
| NFR-08 | Hiệu năng | Báo giá hiển thị gần như tức thì khi nhập form | Đồ thị mạng lưới nhỏ, Dijkstra O(E log V); gọi API có debounce 350 ms; số liệu trang chủ lưu đệm 10 phút |
| NFR-09 | Khả dụng | Giao diện tiếng Việt, dùng được trên điện thoại | Responsive ở 1080 px và 820 px; trang tra cứu kiểm tra ở khổ di động |
| NFR-10 | Triển khai | Chạy được bằng một lệnh | Docker Compose (MySQL) hoặc image đơn chạy SQLite; bản demo trên Render |
| NFR-11 | Chất lượng | Mọi thay đổi được kiểm tra tự động | GitHub Actions: kiểm tra định dạng (Pint), chạy test, build và chạy thử container |
