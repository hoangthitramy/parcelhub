# 2. Quy trình nghiệp vụ

## 2.1 Luồng tổng thể của một bưu gửi

```mermaid
flowchart TD
    A([Khách tạo đơn online]) --> B[Hệ thống tính cước, tuyến, giờ giao]
    A2([Khách mang hàng ra quầy]) --> B2[Nhân viên tiếp nhận tạo đơn tại quầy]
    B --> C{Khách hủy / sửa?}
    C -- Hủy --> X([Đã hủy])
    C -- Không --> D[Quản trị viên phân công bưu tá lấy hàng]
    D --> E[Bưu tá lấy hàng]
    E --> F[Nhân viên bưu cục gốc nhập kho]
    B2 --> G
    F --> G{Đã ở bưu cục phát?}
    G -- Chưa --> H[Chia chọn theo điểm đến kế tiếp]
    H --> I[Đóng túi, niêm phong]
    I --> J[Bàn giao túi lên chuyến xe đúng hướng]
    J --> K[Tài xế xuất bến]
    K --> K2{Sự cố?}
    K2 -- Có --> K3[Báo sự cố, lùi giờ giao của hàng trên xe]
    K3 --> L
    K2 -- Không --> L[Xe đến nơi]
    L --> M[Nhân viên bưu cục đến nhập túi]
    M --> G
    G -- Rồi --> N[Phân công bưu tá đi phát]
    N --> O{Phát được?}
    O -- Được --> P([Đã phát, bưu tá giữ tiền thu hộ])
    P --> Q[Cuối ca nộp tiền, bưu cục đối soát]
    O -- Không --> R[Ghi lý do, hàng quay lại bưu cục]
    R --> S{Đủ 3 lần?}
    S -- Chưa --> N
    S -- Đủ --> T[Chuyển hoàn: đảo người gửi / người nhận, tính tuyến mới]
    T --> H
```

## 2.2 Vòng đời bưu gửi

```mermaid
stateDiagram-v2
    [*] --> created: Khách tạo online
    [*] --> at_office: Tạo tại quầy
    created --> picked_up: Bưu tá lấy hàng
    created --> cancelled: Hủy
    picked_up --> at_office: Nhập kho bưu cục gốc
    at_office --> cancelled: Hủy (khi còn ở bưu cục gốc, chưa vào túi)
    at_office --> in_bag: Đóng túi
    in_bag --> at_office: Lấy ra khỏi túi (túi chưa niêm phong)
    in_bag --> in_transit: Xe xuất bến
    in_transit --> at_office: Nhập túi tại bưu cục đến
    at_office --> out_for_delivery: Phân công phát
    out_for_delivery --> delivered: Phát thành công
    out_for_delivery --> at_office: Phát không thành công
    out_for_delivery --> returned: Phát thành công (hàng chuyển hoàn)
    delivered --> [*]
    returned --> [*]
    cancelled --> [*]
```

## 2.3 Vòng đời túi

```mermaid
stateDiagram-v2
    [*] --> open: Mở túi theo hướng
    open --> sealed: Niêm phong (túi không rỗng)
    sealed --> handed_over: Bàn giao lên chuyến xe đúng hướng
    handed_over --> in_transit: Xe xuất bến
    in_transit --> arrived: Xe đến nơi
    arrived --> received: Bưu cục đến nhập túi
    received --> [*]
```

## 2.4 Vòng đời chuyến xe

```mermaid
stateDiagram-v2
    [*] --> scheduled: Quản trị viên lập chuyến trên một tuyến đang chạy
    scheduled --> in_transit: Tài xế xuất bến (phải có ít nhất 1 túi)
    in_transit --> arrived: Tài xế xác nhận đến nơi
    scheduled --> scheduled: Báo sự cố
    in_transit --> in_transit: Báo sự cố
    arrived --> [*]
```

## 2.5 Đối soát tiền thu hộ

```mermaid
sequenceDiagram
    actor BT as Bưu tá
    actor NV as Nhân viên bưu cục
    participant HT as Hệ thống
    BT->>HT: Xác nhận phát thành công
    HT-->>HT: Ghi nhận bưu tá đang giữ tiền của đơn
    Note over BT: Cuối ca mang tiền về bưu cục
    NV->>HT: Mở trang Thu hộ, chọn bưu tá
    HT-->>NV: Danh sách đơn và tổng tiền theo sổ
    NV->>HT: Nhập số tiền đếm được
    alt Khớp sổ
        HT-->>NV: Lập phiếu nộp, gắn các đơn vào phiếu
    else Lệch
        HT-->>NV: Báo thừa / thiếu bao nhiêu, không lập phiếu
    end
```

## 2.6 So sánh trước và sau

| Vấn đề | Trước (thủ công) | Sau (ParcelHub) |
|---|---|---|
| Tra cứu | Gọi điện từng bưu cục | Trang tra cứu công khai, lịch sử từng bước |
| Báo giá | Tra bảng giá giấy | Tính tự động khi nhập, kể cả khối lượng quy đổi |
| Bỏ nhầm túi | Phát hiện ở bưu cục đến | Từ chối ngay khi quét mã vào túi |
| Xe trễ | Khách không biết | Giờ giao dự kiến tự lùi, hiện trên trang tra cứu |
| Thu hộ | Sổ tay, đối chiếu cuối tháng | Đối soát từng ca, lệch là không xác nhận được |
