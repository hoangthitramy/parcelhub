# 5. User story và tiêu chí chấp nhận

Mỗi tiêu chí chấp nhận viết theo Given / When / Then và có test tự động kiểm chứng (cột cuối). Chạy `php artisan test` để kiểm tra toàn bộ.

## US-01 Báo giá trước khi gửi (UC-03, UC-04)

> Là **khách hàng**, tôi muốn biết cước và ngày giao trước khi gửi, để chọn dịch vụ phù hợp.

| # | Tiêu chí | Test |
|---|---|---|
| 1 | **Given** gói 1,2 kg từ Cầu Giấy đến Quận 1, dịch vụ thường **When** báo giá **Then** tổng cước 40.000 đ, tuyến đi qua các trung tâm, có giờ giao dự kiến | `ApiTest::test_quote_returns_fee_route_and_eta` |
| 2 | **Given** gói nhẹ nhưng cồng kềnh **When** báo giá **Then** tính theo khối lượng quy đổi | `FeeCalculatorTest::test_bulky_parcel_is_charged_by_volumetric_weight` |
| 3 | **Given** dịch vụ nhanh, có thu hộ, khai giá từ 1 triệu **When** báo giá **Then** cộng đủ phụ phí, làm tròn 500 đ | `FeeCalculatorTest::test_express_cod_and_insurance_surcharges` |
| 4 | **Given** khai giá dưới 1 triệu **When** báo giá **Then** không có phí bảo hiểm | `FeeCalculatorTest::test_no_insurance_below_threshold` |

## US-02 Hàng đi đường nhanh nhất (UC-04, UC-13)

> Là **quản trị viên**, tôi muốn hệ thống tự chọn đường nhanh nhất và tự né tuyến đang ngưng.

| # | Tiêu chí | Test |
|---|---|---|
| 1 | **Given** đường ít chặng chậm hơn đường nhiều chặng **When** tìm tuyến **Then** chọn đường có tổng giờ nhỏ hơn | `RoutePlannerTest::test_picks_fastest_path_rather_than_fewest_hops` |
| 2 | **Given** một tuyến bị tạm ngưng **When** tạo đơn mới **Then** đơn đi đường khác | `RoutePlannerTest::test_reroutes_when_a_link_is_suspended` |
| 3 | **Given** không còn đường tới đích **When** tạo đơn **Then** báo lỗi, không tạo | `RoutePlannerTest::test_throws_when_destination_is_unreachable` |

## US-03 Hủy, sửa đơn khi chưa giao hàng đi (UC-05)

> Là **khách hàng**, tôi muốn hủy hoặc sửa đơn nếu bưu tá chưa đến lấy.

| # | Tiêu chí | Test |
|---|---|---|
| 1 | **Given** đơn đang *Chờ thu gom* **When** hủy **Then** đơn *Đã hủy* | `ShipmentLifecycleTest::test_customer_can_cancel_only_before_pickup` |
| 2 | **Given** đơn đã được lấy hàng **When** hủy **Then** bị từ chối | như trên |
| 3 | **Given** đổi khối lượng / điểm đến **When** lưu **Then** cước và tuyến được tính lại | `ShipmentLifecycleTest::test_editing_recalculates_fee_and_route` |
| 4 | **Given** khách A **When** mở đơn của khách B **Then** không xem được | `HttpAccessTest::test_customer_cannot_see_another_customers_shipment` |

## US-04 Không bỏ nhầm túi, không lên nhầm xe (UC-10)

> Là **nhân viên bưu cục**, tôi muốn hệ thống chặn ngay khi tôi bỏ hàng sai hướng.

| # | Tiêu chí | Test |
|---|---|---|
| 1 | **Given** túi đi hướng A **When** quét đơn có điểm đến kế tiếp khác A **Then** từ chối, báo sai hướng | `ShipmentLifecycleTest::test_bagging_rejects_shipment_going_another_direction` |
| 2 | **Given** túi niêm phong đi A **When** bàn giao cho chuyến đi B **Then** từ chối | `ShipmentLifecycleTest::test_bag_cannot_be_handed_to_a_trip_in_another_direction` |

## US-05 Khách biết khi xe trễ (UC-12, UC-01)

> Là **khách hàng**, tôi muốn giờ giao dự kiến được cập nhật khi xe gặp sự cố.

| # | Tiêu chí | Test |
|---|---|---|
| 1 | **Given** xe chở hàng của tôi **When** tài xế báo trễ 90 phút **Then** giờ giao dự kiến lùi 90 phút, lịch sử ghi sự cố | `ShipmentLifecycleTest::test_incident_pushes_back_predicted_delivery_of_shipments_on_board` |
| 2 | **Given** chuyến của tài xế khác **When** tôi (tài xế) thao tác **Then** bị từ chối | `ShipmentLifecycleTest::test_driver_cannot_operate_someone_elses_trip` |

## US-06 Tự chuyển hoàn (UC-08)

> Là **người gửi**, tôi muốn hàng được trả lại nếu không giao được.

| # | Tiêu chí | Test |
|---|---|---|
| 1 | **Given** đơn phát lỗi lần 3 **When** bưu tá ghi lý do **Then** đơn chuyển hoàn, người gửi thành người nhận, có tuyến mới | `ShipmentLifecycleTest::test_three_failed_attempts_turn_the_shipment_into_a_return` |
| 2 | **Given** đơn chuyển hoàn có thu hộ **When** phát cho người gửi **Then** không thu tiền | `CodTest::test_returned_parcel_does_not_collect_cod` |

## US-07 Đối soát tiền thu hộ (UC-17)

> Là **nhân viên bưu cục**, tôi muốn biết bưu tá đang giữ bao nhiêu và chỉ xác nhận khi tiền khớp.

| # | Tiêu chí | Test |
|---|---|---|
| 1 | **Given** bưu tá phát 2 đơn thu hộ 300.000 và 450.000 **When** mở trang Thu hộ **Then** thấy đang giữ 750.000 | `CodTest::test_postman_holds_cash_after_delivery_until_remitted` |
| 2 | **Given** sổ ghi 500.000 **When** nhập 450.000 **Then** báo thiếu 50.000, không lập phiếu | `CodTest::test_counted_amount_must_match_the_book` |
| 3 | **Given** nhân viên bưu cục khác **When** nhận tiền **Then** bị từ chối | `CodTest::test_only_staff_of_the_same_office_can_receive` |
| 4 | **Given** bưu tá **When** mở trang Thu hộ **Then** không có quyền | `CodTest::test_hub_staff_remits_through_the_web` |

## US-08 Không bỏ dở việc khi đổi nhân sự / ngưng bưu cục (UC-13, UC-14)

> Là **quản trị viên**, tôi muốn hệ thống nhắc khi tôi khóa người hoặc ngưng bưu cục mà việc còn dở.

| # | Tiêu chí | Test |
|---|---|---|
| 1 | **Given** bưu tá còn việc lấy hàng **When** khóa tài khoản **Then** từ chối, nêu lý do | `PendingWorkTest::test_postman_with_open_tasks_cannot_be_locked` |
| 2 | **Given** nhân viên không còn việc **When** khóa **Then** thành công | `PendingWorkTest::test_idle_staff_can_be_locked` |
| 3 | **Given** bưu cục còn hàng **When** tạm ngưng **Then** từ chối | `PendingWorkTest::test_office_holding_parcels_cannot_be_paused` |
| 4 | **Given** bưu cục trống **When** tạm ngưng **Then** thành công | `PendingWorkTest::test_empty_office_can_be_paused` |

## US-09 Tra cứu không lộ thông tin (UC-01)

> Là **người nhận**, tôi muốn tra cứu hàng mà không ai khác biết số điện thoại, địa chỉ của tôi.

| # | Tiêu chí | Test |
|---|---|---|
| 1 | **Given** mã vận đơn **When** tra cứu qua API công khai **Then** không có tên, số điện thoại, địa chỉ, cước | `ApiTest::test_public_tracking_hides_personal_data` |

## US-10 Mỗi vai trò chỉ thấy việc của mình

| # | Tiêu chí | Test |
|---|---|---|
| 1 | **Given** đăng nhập một vai trò **When** vào hệ thống **Then** về đúng màn hình làm việc của vai trò đó | `HttpAccessTest::test_every_role_lands_on_its_own_workspace` |
| 2 | **Given** một vai trò **When** mở trang của vai trò khác **Then** bị chặn | `HttpAccessTest::test_roles_are_isolated` |
| 3 | **Given** nhân viên nội bộ **When** gọi API dành cho khách **Then** bị chặn | `ApiTest::test_staff_roles_cannot_use_customer_api` |
