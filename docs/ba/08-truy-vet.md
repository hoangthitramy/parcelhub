# 8. Ma trận truy vết

Từ mỗi use case có thể lần tới quy tắc áp dụng, màn hình người dùng thao tác, đoạn code thực thi và test kiểm chứng.

| Use case | Quy tắc | Màn hình / API | Code | Test |
|---|---|---|---|---|
| UC-01 Tra cứu hành trình | BR-39, BR-40 | `/tra-cuu`, `GET /api/tracking/{code}` | `PublicController::track`, `Api\ShipmentController::track` | `ApiTest::test_public_tracking_hides_personal_data`, `HttpAccessTest::test_public_pages_render` |
| UC-02 Tạo bưu gửi | BR-01..04, BR-10, BR-11, BR-30 | `/shipments/create`, `POST /api/shipments` | `ShipmentService::create` | `HttpAccessTest::test_customer_creates_and_cancels_through_the_web`, `HttpAccessTest::test_invalid_input_is_rejected`, `ShipmentLifecycleTest::test_receptionist_cannot_accept_parcels_for_another_office` |
| UC-03 Tính cước | BR-12..18 | Trang chủ (báo giá), bảng tạm tính, `POST /api/quote` | `FeeCalculator` | `FeeCalculatorTest` (5 test), `HttpAccessTest::test_quote_form_shows_fee_and_route` |
| UC-04 Dự đoán hành trình | BR-20..22 | như UC-03 | `RoutePlanner` | `RoutePlannerTest` (4 test) |
| UC-05 Hủy / sửa | BR-31 | `/shipments/{code}/edit`, nút Hủy | `ShipmentService::update`, `cancel`, `canModify` | `ShipmentLifecycleTest::test_customer_can_cancel_only_before_pickup`, `test_editing_recalculates_fee_and_route` |
| UC-06 Thu gom | BR-32 | `/postman` | `PostmanService::completePickup` | `ShipmentLifecycleTest::test_shipment_travels_from_hanoi_to_saigon_and_is_delivered` |
| UC-07 Phát bưu gửi | BR-32, BR-50 | `/postman` | `PostmanService::deliver` | như trên, `CodTest::test_postman_holds_cash_after_delivery_until_remitted` |
| UC-08 Phát không thành công | BR-33 | `/postman` (Không phát được?) | `PostmanService::failDelivery`, `startReturn` | `ShipmentLifecycleTest::test_three_failed_attempts_turn_the_shipment_into_a_return` |
| UC-09 Nhập, chia chọn | BR-38 | `/hub` | `HubService::receiveShipment`, `receiveBag`, `sortingPlan` | `ShipmentLifecycleTest::test_shipment_travels_from_hanoi_to_saigon_and_is_delivered` |
| UC-10 Đóng túi, bàn giao | BR-34, BR-35 | `/hub`, `/hub/bags/{bag}` | `HubService::addToBag`, `sealBag`, `handOver` | `ShipmentLifecycleTest::test_bagging_rejects_shipment_going_another_direction`, `test_bag_cannot_be_handed_to_a_trip_in_another_direction` |
| UC-11 Thực hiện chuyến xe | BR-37 | `/driver`, `/driver/trips/{trip}` | `TripService::depart`, `arrive` | `ShipmentLifecycleTest::test_driver_cannot_operate_someone_elses_trip` |
| UC-12 Báo sự cố | BR-23 | `/driver/trips/{trip}` | `TripService::reportIncident` | `ShipmentLifecycleTest::test_incident_pushes_back_predicted_delivery_of_shipments_on_board` |
| UC-13 Quản lý mạng lưới | BR-20, BR-61 | `/admin/network` | `Admin\NetworkController`, `PendingWork::atOffice` | `RoutePlannerTest::test_reroutes_when_a_link_is_suspended`, `PendingWorkTest::test_office_holding_parcels_cannot_be_paused`, `test_empty_office_can_be_paused`, `ScreensTest::test_network_map_places_every_office_inside_the_canvas` |
| UC-14 Quản lý tài khoản | BR-60 | `/admin/users` | `Admin\UserController`, `PendingWork::ofUser` | `PendingWorkTest::test_postman_with_open_tasks_cannot_be_locked`, `test_idle_staff_can_be_locked` |
| UC-15 Phân công | BR-36 | `/admin/assignments` | `AssignmentService` | `ShipmentLifecycleTest::test_shipment_travels_from_hanoi_to_saigon_and_is_delivered` |
| UC-16 Xem báo cáo | BR-24 | `/admin` | `ReportService`, `Admin\ReportController` | `ScreensTest::test_staff_screens_render` |
| UC-17 Đối soát thu hộ | BR-50..53 | `/cod`, `/cod/receipts/{code}` | `CodService`, `CodController` | `CodTest` (5 test) |
| Phân quyền chung | NFR-01 | Mọi màn hình | `EnsureRole`, kiểm tra chủ sở hữu | `HttpAccessTest::test_roles_are_isolated`, `test_every_role_lands_on_its_own_workspace`, `ApiTest::test_staff_roles_cannot_use_customer_api`, `ScreensTest::test_label_is_printable_only_by_owner` |

## Độ phủ

- 17 / 17 use case có code thực thi và ít nhất một test kiểm chứng.
- 44 test tự động, 259 lần kiểm tra (assertion), chạy trên mỗi lần đẩy code.
