# 4. Quy tắc nghiệp vụ

Mỗi quy tắc có mã để tham chiếu từ use case, user story và ma trận truy vết. Cột "Thực thi tại" chỉ nơi quy tắc được kiểm tra trong code.

## 4.1 Dữ liệu đầu vào

| Mã | Quy tắc | Thực thi tại |
|---|---|---|
| BR-01 | Số điện thoại người gửi / nhận: bắt đầu bằng 0, tổng 10–11 chữ số | `ShipmentRequest` |
| BR-02 | Khối lượng 1 g – 50 kg; mỗi chiều kích thước 0 – 200 cm | `ShipmentRequest`, `QuoteRequest` |
| BR-03 | Tiền thu hộ 0 – 100.000.000 đ | `ShipmentRequest` |
| BR-04 | Bưu cục gốc và phát phải tồn tại và đang hoạt động | `ShipmentRequest` |

## 4.2 Tạo đơn và cước

| Mã | Quy tắc | Thực thi tại |
|---|---|---|
| BR-10 | Mã vận đơn: `PH` + yymmdd + 5 chữ số ngẫu nhiên, duy nhất | `ShipmentService::generateCode` |
| BR-11 | Đơn tạo online bắt đầu ở *Chờ thu gom*; đơn tại quầy bắt đầu ở *Tại bưu cục* gốc, giờ giao không cộng thời gian thu gom | `ShipmentService::create` |
| BR-12 | Vùng: cùng tỉnh = nội tỉnh; cùng miền = nội miền; còn lại = liên miền | `FeeCalculator::zone` |
| BR-13 | Khối lượng tính cước = max(khối lượng thực, D × R × C / 6000 kg) | `FeeCalculator` |
| BR-14 | Bảng giá (500 g đầu / mỗi 500 g tiếp): nội tỉnh 16.500 / 2.500; nội miền 22.000 / 3.500; liên miền 30.000 / 5.000 | `FeeCalculator::TARIFF` |
| BR-15 | Dịch vụ nhanh: cước chính × 1,5 | `FeeCalculator` |
| BR-16 | Phí thu hộ: 1% số tiền thu hộ, tối thiểu 10.000 đ; không thu hộ thì 0 | `FeeCalculator` |
| BR-17 | Phí bảo hiểm: 0,5% giá trị khai báo, chỉ áp dụng khi khai giá từ 1.000.000 đ | `FeeCalculator` |
| BR-18 | Các khoản phí làm tròn lên bội số 500 đ | `FeeCalculator::roundUpTo500` |

## 4.3 Định tuyến và thời gian

| Mã | Quy tắc | Thực thi tại |
|---|---|---|
| BR-20 | Chỉ dùng tuyến đang chạy nối hai bưu cục đang hoạt động | `RoutePlanner::graph` |
| BR-21 | Chọn đường có tổng giờ chạy nhỏ nhất (không phải ít chặng nhất); không có đường thì không tạo đơn | `RoutePlanner` |
| BR-22 | Giờ giao dự kiến = thu gom (thường 6 h, nhanh 3 h; bỏ qua nếu tạo tại quầy) + giờ chạy + khai thác mỗi điểm trung chuyển (6 h / 3 h) + phát chặng cuối (8 h / 4 h) | `RoutePlanner::plan` |
| BR-23 | Sự cố trễ N phút: giờ giao dự kiến của mọi bưu gửi trên chuyến lùi N phút | `TripService::reportIncident` |
| BR-24 | Đúng hẹn: giờ giao thực tế ≤ giờ giao dự kiến (đã tính sự cố) | `ReportService` |

## 4.4 Thao tác và phân quyền

| Mã | Quy tắc | Thực thi tại |
|---|---|---|
| BR-30 | Nhân viên tiếp nhận chỉ nhận hàng cho bưu cục của mình | `ShipmentService::create` |
| BR-31 | Sửa / hủy được khi: chưa chuyển hoàn, và đang *Chờ thu gom* hoặc đang *Tại bưu cục* gốc mà chưa từng vào túi. Khách chỉ thao tác đơn của mình; nhân viên tiếp nhận chỉ đơn của bưu cục mình | `ShipmentService::canModify` |
| BR-32 | Bưu tá chỉ xử lý việc được giao cho mình và chưa hoàn tất | `PostmanService::lockOpenTask` |
| BR-33 | Phát không thành công lần thứ 3: chuyển hoàn. Đảo người gửi / nhận, đảo bưu cục gốc / phát, tính tuyến mới, đặt lại số lần lỗi | `PostmanService::startReturn` |
| BR-34 | Chỉ bỏ vào túi bưu gửi đang nằm tại bưu cục của túi và có điểm đến kế tiếp trùng điểm đến của túi | `HubService::addToBag` |
| BR-35 | Chỉ bàn giao túi đã niêm phong cho chuyến *Chờ xuất bến* có cùng điểm đi / đến | `HubService::handOver` |
| BR-36 | Bưu tá được giao việc phải đang hoạt động và thuộc bưu cục phụ trách (gốc khi lấy, phát khi giao) | `AssignmentService::ensurePostman` |
| BR-37 | Tài xế chỉ thao tác chuyến của mình; chuyến phải có túi mới được xuất bến | `TripService` |
| BR-38 | Mọi bước chuyển trạng thái chạy trong transaction và khóa dòng, tránh hai người thao tác cùng lúc | Các service |
| BR-39 | Mỗi bước chuyển trạng thái ghi một dòng lịch sử: thời gian, người, bưu cục, mô tả | `ShipmentService::log` |
| BR-40 | Tra cứu công khai trên web che tên người nhận (giữ 2 ký tự đầu, 3 ký tự cuối), không hiện số điện thoại, địa chỉ, cước; API tra cứu công khai không trả thông tin cá nhân | `track.blade.php`, `ShipmentResource` |

## 4.5 Tiền thu hộ

| Mã | Quy tắc | Thực thi tại |
|---|---|---|
| BR-50 | Phát thành công đơn có thu hộ: ghi nhận bưu tá đang giữ số tiền đó. Hàng chuyển hoàn không thu tiền | `PostmanService::deliver`, `Shipment::codToCollect` |
| BR-51 | Số tiền đếm được phải bằng đúng tổng các khoản bưu tá đang giữ; lệch thì không lập phiếu | `CodService::remit` |
| BR-52 | Chỉ nhân viên bưu cục cùng bưu cục với bưu tá, hoặc quản trị viên, được nhận tiền | `CodService::remit` |
| BR-53 | Mỗi lần nộp tạo một phiếu (mã `NT` + yymmdd + 4 ký tự), gắn tất cả các đơn đã nộp | `CodService::remit` |

## 4.6 Bàn giao và tính liên tục (bổ sung v1.1)

| Mã | Quy tắc | Thực thi tại |
|---|---|---|
| BR-60 | Không khóa, đổi vai trò hay đổi bưu cục của nhân viên còn việc chưa xong, còn giữ tiền thu hộ, hoặc còn chuyến xe chưa kết thúc | `PendingWork::ofUser`, `Admin\UserController` |
| BR-61 | Không tạm ngưng bưu cục còn bưu gửi đang nằm tại đó, đang trên đường tới để phát, hoặc còn chuyến xe đi / đến chưa kết thúc | `PendingWork::atOffice`, `Admin\NetworkController` |
