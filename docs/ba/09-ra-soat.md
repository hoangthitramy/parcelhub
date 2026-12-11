# 9. Nhật ký rà soát

## Đợt 11/12/2026

Rà lại toàn bộ 16 use case gốc trên code đang chạy, đối chiếu từng luồng ngoại lệ với quy tắc nghiệp vụ.

### Lỗ hổng đã xử lý

| # | Phát hiện | Rủi ro | Xử lý | Quy tắc |
|---|---|---|---|---|
| 1 | Chưa có quy trình đối soát tiền bưu tá thu hộ | Thất thoát tiền, không biết ai đang giữ bao nhiêu | Thêm UC-17: ghi nhận khi phát, đối soát cuối ca, phiếu nộp | BR-50..53 |
| 2 | Đơn chuyển hoàn vẫn hiện số tiền thu hộ phải thu | Bưu tá thu tiền của chính người gửi | Không thu với hàng chuyển hoàn | BR-50 |
| 3 | Quản trị viên khóa được bưu tá đang còn việc, còn giữ tiền | Việc bị treo, không ai phát; tiền không truy được | Chặn khóa / đổi vai trò / đổi bưu cục khi còn việc dở, nêu rõ lý do | BR-60 |
| 4 | Tạm ngưng được bưu cục đang chứa hàng hoặc là điểm phát của hàng đang đi | Hàng kẹt lại, không phát được | Chặn tạm ngưng khi còn hàng, còn chuyến xe liên quan | BR-61 |

### Điểm còn mở

| # | Vấn đề | Đề xuất | Ưu tiên |
|---|---|---|---|
| 1 | Đơn đã ở trạng thái *Đang phát* không giao lại được cho bưu tá khác (ví dụ bưu tá ốm giữa ca) | Cho phép quản trị viên thu hồi việc phát, đưa đơn về *Tại bưu cục* | Trung bình |
| 2 | Đơn đã nằm trong lộ trình qua một bưu cục bị ngưng không tự tính lại tuyến | Khi tuyến / bưu cục ngưng, tính lại tuyến cho các đơn chưa đi qua đoạn đó | Trung bình |
| 3 | Chưa chuyển tiền thu hộ cho người gửi | Đối soát với người gửi theo kỳ, xuất bảng kê | Cao (khi vận hành thật) |
| 4 | Chưa thông báo cho người nhận | Gửi SMS / Zalo khi đơn bắt đầu đi phát | Thấp |
