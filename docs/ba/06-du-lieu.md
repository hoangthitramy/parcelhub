# 6. Dữ liệu

## 6.1 Sơ đồ quan hệ

```mermaid
erDiagram
    OFFICE ||--o{ NETWORK_LINK : "đi từ / đến"
    OFFICE ||--o{ USER : "có nhân viên"
    USER ||--o{ SHIPMENT : "khách hàng tạo"
    OFFICE ||--o{ SHIPMENT : "gốc / phát / hiện tại"
    SHIPMENT ||--o{ SHIPMENT_EVENT : "lịch sử"
    SHIPMENT ||--o{ TASK : "việc thu gom / phát"
    USER ||--o{ TASK : "bưu tá nhận việc"
    BAG }o--o{ SHIPMENT : "chứa"
    TRIP ||--o{ BAG : "chở"
    USER ||--o{ TRIP : "tài xế"
    TRIP ||--o{ INCIDENT : "sự cố"
    COD_REMITTANCE ||--o{ SHIPMENT : "gồm các khoản"
    USER ||--o{ COD_REMITTANCE : "bưu tá nộp / nhân viên nhận"
```

## 6.2 Từ điển dữ liệu

### offices — Bưu cục, trung tâm khai thác

| Trường | Kiểu | Bắt buộc | Mô tả |
|---|---|---|---|
| code | chuỗi 20, duy nhất | có | Mã bưu cục, ví dụ `HN-CG` |
| name | chuỗi | có | Tên hiển thị |
| type | `hub` / `post_office` | có | Trung tâm khai thác hoặc bưu cục có bưu tá |
| province | chuỗi 60 | có | Tỉnh / thành, dùng xác định vùng cước |
| region | `north` / `central` / `south` | có | Miền |
| address | chuỗi | không | Địa chỉ |
| is_active | logic | có | Tạm ngưng thì không tham gia định tuyến |

### network_links — Tuyến vận chuyển (có hướng)

| Trường | Kiểu | Mô tả |
|---|---|---|
| from_office_id, to_office_id | khóa ngoại, cặp duy nhất | Điểm đi, điểm đến |
| distance_km | số nguyên 1–3000 | Quãng đường |
| transit_hours | thập phân 0,5–96 | Giờ chạy, trọng số khi tìm đường |
| is_active | logic | Tuyến đang chạy |

### users — Tài khoản

| Trường | Kiểu | Mô tả |
|---|---|---|
| name, email (duy nhất), phone | chuỗi | Thông tin cá nhân |
| role | `customer` / `receptionist` / `postman` / `hub_staff` / `driver` / `admin` | Vai trò |
| office_id | khóa ngoại | Bắt buộc với tiếp nhận, bưu tá, nhân viên bưu cục |
| is_active | logic | Bị khóa thì không đăng nhập, không được giao việc |

### shipments — Bưu gửi

| Nhóm | Trường | Mô tả |
|---|---|---|
| Định danh | code (duy nhất), customer_id, created_by | Mã vận đơn, khách hàng sở hữu, người tạo |
| Người gửi / nhận | sender_*, receiver_* (name, phone, address) | Đảo cho nhau khi chuyển hoàn |
| Mạng lưới | origin_office_id, destination_office_id, current_office_id | `current` rỗng khi hàng đang trên xe / đã kết thúc |
| Hàng hóa | weight_grams, length_cm, width_cm, height_cm, content, service | Dịch vụ `standard` / `express` |
| Tiền | cod_amount, declared_value, chargeable_weight_grams, shipping_fee, cod_fee, insurance_fee, total_fee | Đơn vị đồng / gram |
| Kế hoạch | planned_route (JSON danh sách id bưu cục), predicted_delivery_at | Tính lại khi sửa đơn, khi chuyển hoàn; lùi khi có sự cố |
| Trạng thái | status, is_return, failed_attempts, delivered_at, cancelled_at | Xem vòng đời ở mục 2.2 |
| Thu hộ | cod_collected_at, cod_collected_by, cod_remittance_id | Đã thu lúc nào, ai giữ, đã nộp vào phiếu nào |

### shipment_events — Lịch sử hành trình

| Trường | Mô tả |
|---|---|
| shipment_id, status | Đơn và trạng thái tại thời điểm ghi |
| office_id, user_id | Nơi xảy ra, người thực hiện |
| description, occurred_at | Mô tả hiển thị cho khách, thời điểm |

### tasks — Việc của bưu tá

| Trường | Mô tả |
|---|---|
| type | `pickup` / `delivery` |
| postman_id, assigned_by | Người nhận việc, người giao |
| result | `done` / `failed` / `reassigned` / `cancelled`; rỗng là đang mở |
| failure_reason, completed_at | Lý do phát lỗi, thời điểm đóng việc |

### bags, bag_shipment — Túi và hàng trong túi

| Trường | Mô tả |
|---|---|
| code | `TUI` + yymmdd + 4 ký tự |
| origin_office_id, destination_office_id | Hướng của túi |
| trip_id | Chuyến xe chở túi |
| status | `open` → `sealed` → `handed_over` → `in_transit` → `arrived` → `received` |
| sealed_at, received_at | Mốc niêm phong, nhập túi |

### trips, incidents — Chuyến xe và sự cố

| Trường | Mô tả |
|---|---|
| trips.code, vehicle_plate, driver_id | `CX` + yymmdd + 4 ký tự, biển số, tài xế |
| trips.status | `scheduled` → `in_transit` → `arrived` |
| trips.scheduled_at, departed_at, arrived_at | Các mốc thời gian |
| incidents.type | `breakdown` / `traffic` / `accident` / `weather` / `other` |
| incidents.delay_minutes, description | Số phút trễ, mô tả |

### cod_remittances — Phiếu nộp tiền thu hộ

| Trường | Mô tả |
|---|---|
| code | `NT` + yymmdd + 4 ký tự, duy nhất |
| postman_id, office_id, received_by | Người nộp, bưu cục, người nhận tiền |
| amount, shipments_count | Tổng tiền, số đơn trong phiếu |
| note | Ghi chú |
