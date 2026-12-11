# 3. Đặc tả use case

Sơ đồ gốc gồm 6 tác nhân, 16 use case. Phiên bản 1.1 bổ sung UC-17 Đối soát tiền thu hộ.

<p align="center"><img src="../use-case.png" alt="Sơ đồ use case" width="640"></p>

| Mã | Use case | Tác nhân chính | Quan hệ |
|---|---|---|---|
| UC-01 | Tra cứu hành trình | Khách hàng, người nhận | |
| UC-02 | Tạo bưu gửi | Khách hàng, nhân viên tiếp nhận | include UC-03, UC-04 |
| UC-03 | Tính cước | Hệ thống | được include |
| UC-04 | Dự đoán hành trình | Hệ thống | được include |
| UC-05 | Hủy / sửa bưu gửi | Khách hàng, nhân viên tiếp nhận | |
| UC-06 | Thu gom bưu gửi | Bưu tá | |
| UC-07 | Phát bưu gửi | Bưu tá | |
| UC-08 | Phát không thành công | Bưu tá | extend UC-07 |
| UC-09 | Nhập, chia chọn bưu gửi | Nhân viên bưu cục | |
| UC-10 | Đóng túi, bàn giao túi | Nhân viên bưu cục | |
| UC-11 | Thực hiện chuyến xe | Tài xế | |
| UC-12 | Báo sự cố | Tài xế | |
| UC-13 | Quản lý mạng lưới | Quản trị viên | |
| UC-14 | Quản lý tài khoản | Quản trị viên | |
| UC-15 | Phân công công việc | Quản trị viên | |
| UC-16 | Xem báo cáo | Quản trị viên | |
| UC-17 | Đối soát tiền thu hộ | Nhân viên bưu cục, quản trị viên | mới ở v1.1 |

Các quy tắc `BR-xx` được định nghĩa ở [Quy tắc nghiệp vụ](04-quy-tac-nghiep-vu.md).

---

## UC-01 Tra cứu hành trình

| Mục | Nội dung |
|---|---|
| Tác nhân | Bất kỳ ai có mã vận đơn (không cần đăng nhập) |
| Tiền điều kiện | Không |
| Kích hoạt | Nhập mã vận đơn ở trang chủ / trang tra cứu, hoặc gọi `GET /api/tracking/{code}` |
| Hậu điều kiện | Không thay đổi dữ liệu |

**Luồng chính**
1. Người dùng nhập mã vận đơn.
2. Hệ thống tìm bưu gửi theo mã (không phân biệt hoa thường, bỏ khoảng trắng).
3. Hệ thống hiển thị: trạng thái, thanh tiến trình 5 bước, tuyến đi, giờ giao dự kiến, lịch sử từng bước (thời gian, nơi xảy ra, mô tả).

**Ngoại lệ**
- 2a. Không có mã: báo "không tìm thấy", không tiết lộ mã đó có tồn tại hay không.

**Quy tắc:** BR-40 (che thông tin cá nhân).

## UC-02 Tạo bưu gửi

| Mục | Nội dung |
|---|---|
| Tác nhân | Khách hàng (online), nhân viên tiếp nhận (tại quầy), quản trị viên |
| Tiền điều kiện | Đã đăng nhập; bưu cục gốc và phát đang hoạt động |
| Kích hoạt | Bấm "Tạo đơn" |
| Hậu điều kiện | Có bưu gửi mới với mã vận đơn, cước, tuyến, giờ giao dự kiến; ghi một dòng lịch sử |

**Luồng chính**
1. Người dùng nhập người gửi, người nhận, bưu cục gốc / phát, khối lượng, kích thước, dịch vụ, tiền thu hộ, giá trị khai báo.
2. Trong lúc nhập, hệ thống hiển thị bảng tạm tính (include UC-03, UC-04).
3. Người dùng xác nhận.
4. Hệ thống kiểm tra dữ liệu (BR-01..BR-04), tính lại cước và tuyến, sinh mã vận đơn duy nhất.
5. Đơn online có trạng thái *Chờ thu gom*; đơn tại quầy có trạng thái *Tại bưu cục* ngay tại bưu cục gốc (BR-11).
6. Hệ thống hiển thị chi tiết đơn, cho phép in phiếu gửi có mã vạch.

**Luồng phụ**
- 4a. Nhân viên tiếp nhận chọn bưu cục gốc khác bưu cục của mình: từ chối (BR-30).

**Ngoại lệ**
- 4b. Không có tuyến đi tới bưu cục phát (tuyến bị ngưng): báo lỗi, không tạo đơn (BR-21).
- 4c. Dữ liệu sai định dạng: hiện lỗi tại từng trường, giữ nguyên dữ liệu đã nhập.

## UC-03 Tính cước

| Mục | Nội dung |
|---|---|
| Tác nhân | Hệ thống (được UC-02, UC-05 include); khách vãng lai qua trang báo giá / `POST /api/quote` |
| Đầu vào | Bưu cục gốc, phát, khối lượng, kích thước, dịch vụ, thu hộ, khai giá |
| Đầu ra | Vùng tính cước, khối lượng tính cước, cước chính, phí thu hộ, phí bảo hiểm, tổng |

**Luồng chính**
1. Xác định vùng: nội tỉnh / nội miền / liên miền (BR-12).
2. Khối lượng tính cước = max(thực tế, quy đổi) (BR-13).
3. Cước chính theo bảng giá 500 g đầu và mỗi 500 g tiếp (BR-14); dịch vụ nhanh × 1,5 (BR-15).
4. Cộng phí thu hộ (BR-16) và phí bảo hiểm (BR-17); làm tròn lên 500 đ (BR-18).

Ví dụ: 1,2 kg, Cầu Giấy (Hà Nội) → Quận 1 (TP.HCM), chuyển phát thường = 30.000 + 2 × 5.000 = **40.000 đ**.

## UC-04 Dự đoán hành trình

| Mục | Nội dung |
|---|---|
| Tác nhân | Hệ thống |
| Đầu ra | Danh sách bưu cục trên tuyến, số giờ chạy xe, giờ giao dự kiến |

**Luồng chính**
1. Dựng đồ thị từ các tuyến đang chạy giữa các bưu cục đang hoạt động (BR-20).
2. Tìm đường có tổng giờ chạy nhỏ nhất (Dijkstra) (BR-21).
3. Giờ giao dự kiến = giờ hiện tại + thu gom + giờ chạy + khai thác tại mỗi điểm trung chuyển + phát chặng cuối (BR-22).

**Ngoại lệ**
- 2a. Không có đường: báo "không có tuyến vận chuyển", use case gọi tới dừng lại.

## UC-05 Hủy / sửa bưu gửi

| Mục | Nội dung |
|---|---|
| Tác nhân | Khách hàng (đơn của mình), nhân viên tiếp nhận (đơn của bưu cục mình), quản trị viên |
| Tiền điều kiện | Đơn còn sửa được (BR-31) |
| Hậu điều kiện | Sửa: cước, tuyến, giờ giao được tính lại. Hủy: trạng thái *Đã hủy*, các việc đang giao bị đóng |

**Luồng chính (sửa)**
1. Người dùng mở đơn, bấm "Sửa".
2. Thay đổi thông tin, hệ thống tính lại cước và tuyến (include UC-03, UC-04).
3. Lưu; ghi lịch sử kèm cước mới.

**Luồng chính (hủy)**
1. Người dùng bấm "Hủy đơn", nhập lý do (không bắt buộc).
2. Hệ thống khóa bản ghi, kiểm tra lại BR-31, đổi trạng thái, đóng việc thu gom đang mở.

**Luồng phụ**
- 2a. Đơn tạo tại quầy: không cho đổi bưu cục gốc.

**Ngoại lệ**
- Đơn đã được lấy hàng / đã vào túi / đang chuyển hoàn: từ chối với thông báo "đã được xử lý".

## UC-06 Thu gom bưu gửi

| Mục | Nội dung |
|---|---|
| Tác nhân | Bưu tá |
| Tiền điều kiện | Được phân công lấy hàng (UC-15); đơn ở *Chờ thu gom* |
| Hậu điều kiện | Đơn *Đã lấy hàng*; việc được đóng |

**Luồng chính**
1. Bưu tá mở "Việc hôm nay", thấy địa chỉ, số điện thoại người gửi, khối lượng.
2. Bưu tá đến lấy hàng, bấm "Đã lấy hàng".
3. Hệ thống ghi nhận, ghi lịch sử.
4. Hàng được mang về bưu cục gốc và nhập kho (UC-09).

**Ngoại lệ**
- Việc không phải của mình hoặc đã xử lý: từ chối (BR-32).

## UC-07 Phát bưu gửi

| Mục | Nội dung |
|---|---|
| Tác nhân | Bưu tá |
| Tiền điều kiện | Được phân công phát; đơn *Đang phát* |
| Hậu điều kiện | Đơn *Đã phát* (hoặc *Đã hoàn* nếu là hàng chuyển hoàn); bưu tá giữ tiền thu hộ (nếu có) |

**Luồng chính**
1. Bưu tá thấy danh sách cần phát, kèm số tiền thu hộ phải thu.
2. Giao hàng, thu tiền, bấm "Đã giao".
3. Hệ thống ghi giờ giao, đóng việc, ghi nhận bưu tá đang giữ tiền thu hộ (BR-50).

**Điểm mở rộng:** không giao được → UC-08.

## UC-08 Phát không thành công

| Mục | Nội dung |
|---|---|
| Tác nhân | Bưu tá |
| Kích hoạt | Từ UC-07, bấm "Không phát được?" |
| Hậu điều kiện | Đơn quay về *Tại bưu cục*; tăng số lần phát lỗi; có thể chuyển hoàn |

**Luồng chính**
1. Bưu tá chọn lý do (vắng nhà, không liên lạc được, từ chối nhận, sai địa chỉ, hẹn phát lại) và ghi chú.
2. Hệ thống đóng việc với kết quả "lỗi", tăng số lần phát lỗi, đưa đơn về bưu cục phát.
3. Nếu đủ 3 lần: chuyển hoàn (BR-33).

## UC-09 Nhập, chia chọn bưu gửi

| Mục | Nội dung |
|---|---|
| Tác nhân | Nhân viên bưu cục |
| Hậu điều kiện | Hàng ở *Tại bưu cục*, được nhóm theo điểm đến kế tiếp |

**Luồng chính**
1. Nhập hàng thu gom: quét / gõ mã vận đơn; hệ thống kiểm tra đơn *Đã lấy hàng* và thuộc bưu cục gốc này.
2. Nhập túi đến: chọn túi đã đến, hệ thống chuyển mọi đơn trong túi về bưu cục này.
3. Màn hình chia chọn nhóm hàng theo điểm đến kế tiếp; nhóm "phát tại chỗ" là hàng đã tới bưu cục phát.

**Ngoại lệ**
- Đơn không ở trạng thái chờ nhập, hoặc thuộc bưu cục khác: từ chối.
- Túi không gửi đến bưu cục này hoặc chưa đến nơi: từ chối.

## UC-10 Đóng túi, bàn giao túi

| Mục | Nội dung |
|---|---|
| Tác nhân | Nhân viên bưu cục |
| Hậu điều kiện | Túi niêm phong được gắn vào một chuyến xe |

**Luồng chính**
1. Mở túi cho một hướng (bưu cục đến).
2. Quét từng bưu gửi vào túi; hệ thống kiểm tra đúng hướng (BR-34).
3. Niêm phong túi (túi phải có hàng).
4. Chọn chuyến xe đang chờ xuất bến, cùng điểm đi / điểm đến với túi, bàn giao (BR-35).

**Luồng phụ**
- 2a. Lấy bưu gửi ra khỏi túi khi túi chưa niêm phong.

**Ngoại lệ**
- Túi của bưu cục khác, túi đã niêm phong, chuyến đã xuất bến, chuyến sai hướng: từ chối.

## UC-11 Thực hiện chuyến xe

| Mục | Nội dung |
|---|---|
| Tác nhân | Tài xế |
| Tiền điều kiện | Chuyến được giao cho tài xế này |

**Luồng chính**
1. Tài xế xem chuyến: tuyến, biển số, các túi trên xe, giờ đến dự kiến.
2. Bấm "Xuất bến" (chuyến phải có ít nhất một túi): túi và hàng chuyển sang *Đang vận chuyển*.
3. Đến nơi bấm "Đã đến": túi chuyển *Đã đến, chờ nhập* để bưu cục đến nhập (UC-09).

**Ngoại lệ**
- Chuyến của tài xế khác, sai thứ tự (đến nơi khi chưa xuất bến...): từ chối.

## UC-12 Báo sự cố

| Mục | Nội dung |
|---|---|
| Tác nhân | Tài xế |
| Tiền điều kiện | Chuyến chưa kết thúc |
| Hậu điều kiện | Có bản ghi sự cố; giờ giao dự kiến của mọi bưu gửi trên xe lùi đúng số phút trễ |

**Luồng chính**
1. Chọn loại (hỏng xe, tắc đường, tai nạn, thời tiết, khác), nhập số phút trễ và mô tả.
2. Hệ thống lưu sự cố, lùi giờ giao dự kiến, ghi lịch sử cho từng bưu gửi (BR-23).

## UC-13 Quản lý mạng lưới

| Mục | Nội dung |
|---|---|
| Tác nhân | Quản trị viên |

**Luồng chính**
1. Xem sơ đồ mạng lưới và danh sách bưu cục, tuyến.
2. Thêm / sửa bưu cục (mã, tên, loại, tỉnh, miền, địa chỉ).
3. Thêm tuyến (một hoặc hai chiều) với quãng đường và số giờ chạy.
4. Tạm ngưng / mở lại bưu cục hoặc tuyến: các đơn tạo sau tự tìm đường khác (BR-20).

**Ngoại lệ**
- Tạm ngưng bưu cục còn hàng đang nằm tại đó, đang trên đường tới để phát, hoặc còn chuyến xe chưa kết thúc: từ chối, liệt kê lý do (BR-61).

## UC-14 Quản lý tài khoản

| Mục | Nội dung |
|---|---|
| Tác nhân | Quản trị viên |

**Luồng chính**
1. Lọc danh sách theo vai trò.
2. Tạo tài khoản (vai trò cần bưu cục thì bắt buộc chọn bưu cục), mật khẩu tối thiểu 8 ký tự.
3. Sửa thông tin, khóa / mở khóa.

**Ngoại lệ**
- Khóa chính mình: từ chối.
- Khóa hoặc đổi vai trò / bưu cục của người còn việc dở (việc chưa xong, tiền thu hộ chưa nộp, chuyến chưa kết thúc): từ chối, liệt kê lý do (BR-60).

## UC-15 Phân công công việc

| Mục | Nội dung |
|---|---|
| Tác nhân | Quản trị viên |

**Luồng chính**
1. Xem đơn chờ giao thu gom, đơn chờ giao phát và các chuyến xe chưa hoàn thành.
2. Giao việc lấy hàng cho bưu tá của bưu cục gốc; giao lại thì việc cũ được đóng với kết quả "giao lại".
3. Giao việc phát cho bưu tá của bưu cục phát: đơn chuyển *Đang phát*.
4. Lập chuyến xe: chọn tuyến đang chạy, tài xế, biển số, giờ xuất bến.

**Ngoại lệ**
- Người được chọn không đúng vai trò, bị khóa, hoặc khác bưu cục: từ chối (BR-36).
- Không có tuyến trực tiếp giữa hai điểm: từ chối lập chuyến.

## UC-16 Xem báo cáo

| Mục | Nội dung |
|---|---|
| Tác nhân | Quản trị viên |

**Nội dung**
- Sản lượng, doanh thu theo ngày; tỷ lệ đúng hẹn (BR-24); phân bổ trạng thái.
- Đang diễn ra: chuyến đang chạy, chờ xuất bến, đang phát, chờ phân công, đơn quá hạn, tiền thu hộ chưa nộp.
- Lý do phát lỗi, sự cố gần đây, bưu cục có sản lượng cao nhất.

## UC-17 Đối soát tiền thu hộ

| Mục | Nội dung |
|---|---|
| Tác nhân | Nhân viên bưu cục (bưu cục của bưu tá), quản trị viên |
| Tiền điều kiện | Bưu tá đang giữ ít nhất một khoản thu hộ |
| Hậu điều kiện | Có phiếu nộp; các đơn được gắn vào phiếu, không còn tính là "đang giữ" |

**Luồng chính**
1. Mở trang Thu hộ: danh sách bưu tá của bưu cục và số tiền mỗi người đang giữ.
2. Chọn bưu tá: hệ thống liệt kê từng đơn, giờ thu, số tiền, tổng phải nộp.
3. Đếm tiền mặt, nhập số tiền đếm được, ghi chú nếu cần.
4. Hệ thống khóa các đơn bưu tá đang giữ, so khớp (BR-51), lập phiếu nộp có mã riêng.
5. In phiếu nộp có chữ ký hai bên.

**Ngoại lệ**
- 4a. Số tiền lệch: báo thừa / thiếu bao nhiêu, không lập phiếu.
- 4b. Nhân viên khác bưu cục: từ chối (BR-52).
- 4c. Bưu tá không giữ khoản nào: từ chối.
