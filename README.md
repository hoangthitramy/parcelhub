# ParcelHub

[![CI](https://github.com/hoangthitramy/parcelhub/actions/workflows/ci.yml/badge.svg)](https://github.com/hoangthitramy/parcelhub/actions/workflows/ci.yml)

**Bản chạy thử:** https://parcelhub.onrender.com (vào trang đăng nhập, bấm một vai trò để dùng thử; gói miễn phí nên lần mở đầu có thể chờ khoảng một phút)

Hệ thống quản lý chuyển phát cho một mạng lưới nhiều bưu cục, viết bằng Laravel. Một đơn hàng đi từ quầy nhận gửi, qua bưu tá lấy hàng, các trung tâm khai thác, xe tải liên tỉnh, rồi tới bưu tá phát. Mỗi khâu có màn hình riêng cho người phụ trách và đều cập nhật lên cùng một đơn.

Đề tài xuất phát từ bài phân tích thiết kế hệ thống (sơ đồ use case bên dưới). Mình làm tiếp phần cài đặt để có một sản phẩm chạy được thật, kèm dữ liệu mẫu 14 ngày để thử mọi vai trò.

![Trang chủ](docs/screenshots/home.png)

## Tính năng chính

- **Tạo đơn là có ngay cước và tuyến đi.** Cước tính theo vùng và khối lượng quy đổi. Tuyến đi được tìm bằng thuật toán Dijkstra trên mạng lưới tuyến xe đang chạy. Form tạo đơn có bảng tạm tính cập nhật ngay khi gõ.
- **Tra cứu công khai.** Xem hàng đang ở đâu, đã qua những điểm nào, giao dự kiến lúc nào. Tên người nhận được che, không lộ số điện thoại.
- **Khai thác tại bưu cục.** Hàng được nhóm theo điểm đến kế tiếp. Hệ thống chặn việc bỏ nhầm túi hoặc giao túi lên xe đi sai hướng.
- **Chuyến xe và sự cố.** Tài xế báo sự cố kèm số phút trễ, giờ giao dự kiến của toàn bộ hàng trên xe được lùi theo.
- **Phát hàng và chuyển hoàn.** Bưu tá xác nhận phát hoặc ghi lý do không phát được. Lần thứ 3 không thành công thì đơn tự đổi chiều về người gửi.
- **Đối soát tiền thu hộ.** Bưu tá thu tiền khi phát, cuối ca nộp về bưu cục. Nhân viên bưu cục nhập số tiền đếm được, lệch một đồng so với sổ là không xác nhận được. Mỗi lần nộp có phiếu in kèm danh sách đơn.
- **In phiếu gửi** khổ A6 có mã vạch Code 128 (tự sinh SVG, không dùng thư viện).
- **Tổng quan cho quản lý:** sản lượng, doanh thu theo ngày, tỷ lệ đúng hẹn, lý do phát lỗi, sơ đồ mạng lưới.
- **REST API** dùng token Sanctum cho tra cứu, báo giá và quản lý đơn.

## Phân tích yêu cầu

Bộ tài liệu phân tích nghiệp vụ đầy đủ (đặc tả use case, quy tắc nghiệp vụ, user story, từ điển dữ liệu, ma trận truy vết) nằm trong [`docs/ba`](docs/ba/README.md).

<p align="center"><img src="docs/use-case.png" alt="Sơ đồ use case" width="680"></p>

6 tác nhân, 16 use case. «Tạo bưu gửi» luôn kéo theo «Tính cước» và «Dự đoán hành trình» (include). «Phát không thành công» là nhánh mở rộng của «Phát bưu gửi» (extend).

| Tác nhân | Việc chính | Code |
|---|---|---|
| Khách hàng | Tra cứu hành trình, tạo đơn, sửa / hủy đơn khi chưa lấy hàng | `ShipmentService`, `PublicController` |
| Nhân viên tiếp nhận | Nhận gửi tại quầy | `ShipmentService::create()` |
| Bưu tá | Thu gom, phát hàng, phát không thành công, nộp tiền thu hộ | `PostmanService` |
| Nhân viên bưu cục | Nhập kho, chia chọn, đóng túi, bàn giao túi, nhận tiền thu hộ | `HubService`, `CodService` |
| Tài xế | Thực hiện chuyến xe, báo sự cố | `TripService` |
| Quản trị viên | Mạng lưới, tài khoản, phân công, báo cáo | `Admin\*`, `AssignmentService`, `ReportService` |

## Trạng thái của một đơn

```mermaid
stateDiagram-v2
    direction LR
    [*] --> created: khách tạo đơn
    [*] --> at_office: nhận tại quầy
    created --> picked_up: bưu tá lấy hàng
    created --> cancelled: hủy
    picked_up --> at_office: nhập kho
    at_office --> in_bag: đóng túi
    in_bag --> in_transit: xe xuất bến
    in_transit --> at_office: nhập túi ở điểm kế tiếp
    at_office --> out_for_delivery: giao bưu tá phát
    out_for_delivery --> delivered: phát thành công
    out_for_delivery --> at_office: phát lỗi (lần 3 thì chuyển hoàn)
    out_for_delivery --> returned: phát xong hàng hoàn
```

Mọi bước chuyển trạng thái chạy trong transaction và khóa dòng (`lockForUpdate`), nên hai người không thể cùng thao tác trên một đơn, một túi hay một chuyến xe. Mỗi bước ghi một dòng vào `shipment_events`, trang tra cứu đọc lại các dòng này.

## Một vài chỗ đáng chú ý

**Tìm tuyến.** Mạng lưới là đồ thị có hướng, cạnh là tuyến xe với số giờ chạy. `RoutePlanner` chạy Dijkstra với `SplPriorityQueue`. Ví dụ Hà Nội → TP.HCM đi qua Đà Nẵng (14 + 16 giờ) thay vì tuyến thẳng 32 giờ. Tạm ngưng một tuyến ở trang Mạng lưới thì các đơn tạo sau tự đi đường khác.

**Giờ giao dự kiến** = thời gian thu gom + giờ chạy xe + thời gian khai thác ở mỗi điểm trung chuyển + phát chặng cuối. Dịch vụ nhanh có các mốc ngắn hơn. Chỉ số «đúng hẹn» trong báo cáo so giờ giao thực tế với con số này.

**Bảng giá.** Khối lượng tính cước = max(khối lượng thực, D × R × C / 6000). Giá gồm 500 g đầu và mỗi 500 g tiếp theo, chia 3 vùng: nội tỉnh, nội miền, liên miền. Dịch vụ nhanh × 1,5. Thu hộ 1% (tối thiểu 10.000 đ). Bảo hiểm 0,5% khi khai giá từ 1 triệu. Làm tròn lên 500 đ.

**Tiền thu hộ.** Khi phát thành công, đơn được đánh dấu `cod_collected_at` / `cod_collected_by`: tiền đang nằm trong tay bưu tá. `CodService::remit()` khóa các đơn bưu tá đang giữ, so tổng với số tiền nhân viên bưu cục đếm được, khớp thì lập phiếu `cod_remittances` và gắn các đơn vào phiếu. Hàng chuyển hoàn không thu tiền. Chỉ nhân viên cùng bưu cục (hoặc quản trị viên) mới nhận được tiền của bưu tá đó.

**Dữ liệu mẫu.** `DemoActivitySeeder` không chèn thẳng vào bảng mà gọi lại chính các service nghiệp vụ, chạy theo ca 6 tiếng trong 14 ngày (dùng `Carbon::setTestNow`). Nhờ vậy lịch sử hành trình có giờ giấc hợp lý, có sự cố, có lần phát lỗi, và báo cáo ra số liệu thật. Ca cuối được để dở dang để mỗi tài khoản đăng nhập vào là có việc để bấm.

## Ảnh chụp

| | |
|---|---|
| **Tổng quan (quản trị viên)** ![](docs/screenshots/admin-reports.png) | **Mạng lưới** ![](docs/screenshots/admin-network.png) |
| **Tạo đơn, tạm tính trực tiếp** ![](docs/screenshots/shipment-create.png) | **Chi tiết đơn** ![](docs/screenshots/shipment-detail.png) |
| **Khai thác tại trung tâm** ![](docs/screenshots/hub.png) | **Việc hôm nay của bưu tá** ![](docs/screenshots/postman.png) |
| **Chuyến xe của tài xế** ![](docs/screenshots/driver-trip.png) | **Tra cứu hành trình** ![](docs/screenshots/tracking.png) |
| **Phân công** ![](docs/screenshots/admin-assignments.png) | **Phiếu gửi có mã vạch** ![](docs/screenshots/label.png) |
| **Đối soát thu hộ** ![](docs/screenshots/cod.png) | |

## Chạy thử

Cần PHP 8.3 trở lên và Composer.

```bash
composer install
cp .env.example .env
php artisan key:generate
touch database/database.sqlite
php artisan migrate --seed
php artisan serve
```

Mở http://localhost:8000/login và bấm vào một vai trò để vào nhanh (tắt bằng `APP_DEMO_LOGIN=false`). Mật khẩu chung của tài khoản mẫu là `password`.

| Vai trò | Email |
|---|---|
| Khách hàng | khachhang@parcelhub.test |
| Nhân viên tiếp nhận (Cầu Giấy) | tiepnhan@parcelhub.test |
| Bưu tá (Cầu Giấy) | buuta@parcelhub.test |
| Nhân viên bưu cục (TT Hà Nội) | buucuc@parcelhub.test |
| Nhân viên bưu cục Cầu Giấy (nhận tiền thu hộ) | buucuc.cg@parcelhub.test |
| Tài xế | taixe@parcelhub.test |
| Quản trị viên | admin@parcelhub.test |

Hoặc dùng Docker (kèm MySQL 8.4):

```bash
docker compose up --build
```

### Triển khai lên Render

Repo có sẵn `render.yaml`. Trên Render chọn **New → Blueprint**, trỏ tới repo này là xong: image Docker chạy SQLite, lần đầu khởi động tự tạo bảng và nạp dữ liệu mẫu. Gói miễn phí sẽ ngủ sau 15 phút không có truy cập, lần mở đầu tiên mất khoảng một phút.

Chạy test:

```bash
php artisan test
```

Có 44 test: bảng giá, tìm tuyến, trọn vòng đời một đơn Hà Nội → TP.HCM (kể cả chuyển hoàn), đối soát thu hộ, chặn khóa nhân viên / ngưng bưu cục khi còn việc dở, phân quyền giữa các vai trò, API và các màn hình chính. CI còn build image Docker và chạy thử container.

## API

| | Đường dẫn | |
|---|---|---|
| POST | `/api/tokens` | Đăng nhập, nhận token |
| GET | `/api/tracking/{code}` | Tra cứu công khai |
| POST | `/api/quote` | Báo giá và tuyến dự kiến |
| GET | `/api/shipments` | Đơn của tài khoản |
| POST | `/api/shipments` | Tạo đơn |
| GET | `/api/shipments/{code}` | Chi tiết đơn |
| PUT | `/api/shipments/{code}` | Sửa đơn (khi chưa lấy hàng) |
| POST | `/api/shipments/{code}/cancel` | Hủy đơn |

```bash
curl -X POST http://localhost:8000/api/quote \
  -H 'Content-Type: application/json' -H 'Accept: application/json' \
  -d '{"origin_office_id":4,"destination_office_id":10,"weight_grams":1200,"service":"standard"}'
```

Kết quả (rút gọn): cước 40.000 đ, vùng liên miền, tuyến Cầu Giấy → TT Hà Nội → TT Đà Nẵng → TT TP.HCM → Quận 1, tổng 32 giờ chạy xe.

## Cấu trúc thư mục

```
app/
  Enums/            Vai trò, trạng thái đơn / túi / chuyến, dịch vụ, miền
  Services/         Toàn bộ nghiệp vụ (controller chỉ gọi vào đây)
  Support/          Barcode (Code 128), NetworkMap (tọa độ sơ đồ), Money
  Http/Controllers/ Theo vai trò, Admin/, Api/
database/seeders/   12 bưu cục, 15 tài khoản, 14 ngày hoạt động mẫu
resources/views/    Blade; CSS viết tay ở public/css/app.css, không cần build
tests/Feature/      35 test
```

## Hướng phát triển

- Gửi thông báo (email / Zalo) cho người nhận khi đơn bắt đầu đi phát.
- Chuyển tiền thu hộ cho người gửi theo kỳ (hiện mới đối soát giữa bưu tá và bưu cục).
- Ứng dụng di động cho bưu tá, quét mã vạch bằng camera.
