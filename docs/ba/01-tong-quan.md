# 1. Tổng quan và phạm vi

## 1.1 Bối cảnh

Một doanh nghiệp chuyển phát vận hành nhiều bưu cục và trung tâm khai thác trên cả nước. Mỗi khâu (nhận hàng, lấy hàng, chia chọn, vận chuyển, phát hàng) do một nhóm người khác nhau phụ trách và thường ghi chép riêng. Hệ quả:

- Khách hỏi "hàng đang ở đâu" thì nhân viên phải gọi qua nhiều nơi.
- Hàng bị bỏ nhầm túi, lên nhầm xe chỉ phát hiện khi đã chạy hàng trăm km.
- Xe gặp sự cố, khách không được báo giờ giao mới.
- Tiền thu hộ bưu tá cầm về khó đối chiếu, dễ thất thoát.

## 1.2 Mục tiêu

| Mã | Mục tiêu | Cách đo |
|---|---|---|
| MT-01 | Mọi bưu gửi có hành trình tra cứu được theo thời gian thực | 100% bước chuyển trạng thái sinh một dòng lịch sử |
| MT-02 | Báo giá và ngày giao dự kiến ngay khi tạo đơn | Có cước và giờ giao dự kiến trước khi xác nhận |
| MT-03 | Chặn sai sót ở khâu khai thác | Hệ thống từ chối bỏ túi sai hướng, giao túi lên xe sai hướng |
| MT-04 | Giao hàng đúng hẹn | Theo dõi tỷ lệ đúng hẹn trên trang tổng quan |
| MT-05 | Không thất thoát tiền thu hộ | Số tiền nộp phải khớp sổ đến từng đồng |

## 1.3 Các bên liên quan và tác nhân

| Tác nhân | Mô tả | Mối quan tâm chính |
|---|---|---|
| Khách hàng | Người gửi hàng có tài khoản | Giá, giờ giao, biết hàng đang ở đâu |
| Nhân viên tiếp nhận | Làm việc tại quầy một bưu cục | Nhận hàng nhanh, tính đúng cước |
| Bưu tá | Thuộc một bưu cục, đi lấy và phát hàng | Danh sách việc trong ngày rõ ràng, ghi nhận kết quả nhanh |
| Nhân viên bưu cục | Khai thác tại bưu cục / trung tâm | Biết hàng nào đi hướng nào, đóng túi không nhầm |
| Tài xế | Chạy tuyến giữa hai bưu cục | Biết chở túi nào, báo sự cố dễ dàng |
| Quản trị viên | Quản lý vận hành | Mạng lưới, nhân sự, phân công, số liệu |
| Người nhận | Không có tài khoản | Tra cứu bằng mã vận đơn, không lộ thông tin cá nhân |

## 1.4 Phạm vi

**Trong phạm vi**

- Tạo, sửa, hủy bưu gửi; tính cước; dự đoán tuyến và giờ giao.
- Tra cứu công khai và báo giá công khai.
- Thu gom, phát hàng, phát không thành công, chuyển hoàn tự động.
- Nhập kho, chia chọn, đóng túi, niêm phong, bàn giao túi lên xe, nhập túi đến.
- Lập chuyến xe, xuất bến, đến nơi, báo sự cố.
- Đối soát tiền thu hộ giữa bưu tá và bưu cục.
- Quản lý mạng lưới (bưu cục, tuyến), tài khoản, phân công; báo cáo.
- REST API cho khách hàng doanh nghiệp.

**Ngoài phạm vi (phiên bản này)**

- Thanh toán trực tuyến, xuất hóa đơn điện tử.
- Chuyển tiền thu hộ cho người gửi theo kỳ.
- Gửi SMS / email / Zalo thông báo.
- Ứng dụng di động, quét mã vạch bằng camera.
- Tối ưu lộ trình đi phát trong nội thành.

## 1.5 Giả định và ràng buộc

- Mỗi nhân viên (trừ tài xế và quản trị viên) thuộc đúng một bưu cục.
- Tuyến vận chuyển là có hướng; tuyến hai chiều được khai báo thành hai tuyến.
- Thời gian chạy mỗi tuyến là cố định theo cấu hình, sai lệch thực tế được ghi nhận qua sự cố.
- Tiền tệ là VND, số nguyên, không có phần lẻ.

## 1.6 Thuật ngữ

| Thuật ngữ | Nghĩa |
|---|---|
| Bưu gửi / đơn | Một kiện hàng có mã vận đơn riêng (dạng `PH` + ngày + 5 số) |
| Bưu cục gốc / phát | Nơi nhận hàng / nơi giao hàng cho người nhận |
| Trung tâm khai thác (hub) | Bưu cục lớn chỉ trung chuyển, không có bưu tá |
| Chia chọn | Nhóm hàng theo điểm đến kế tiếp trên tuyến |
| Túi | Đơn vị đóng gói nhiều bưu gửi cùng hướng để chở trên một chuyến xe |
| Khối lượng quy đổi | D × R × C (cm) / 6000, tính bằng kg |
| Thu hộ (COD) | Tiền bưu tá thu của người nhận thay cho người gửi |
| Chuyển hoàn | Đảo chiều bưu gửi, trả hàng về người gửi |
| Đúng hẹn | Giao thực tế không muộn hơn giờ giao dự kiến |
