# Tài liệu phân tích nghiệp vụ ParcelHub

Bộ tài liệu mô tả hệ thống từ góc nhìn nghiệp vụ: vì sao cần, ai dùng, quy trình đi thế nào, quy tắc nào phải giữ, dữ liệu gồm những gì. Mỗi yêu cầu đều lần được tới màn hình, đoạn code và test kiểm chứng nó.

<table>
  <tr>
    <td align="center" width="16%"><h3>6</h3><sub>tác nhân</sub></td>
    <td align="center" width="16%"><h3>17</h3><sub>use case</sub></td>
    <td align="center" width="16%"><h3>35</h3><sub>quy tắc nghiệp vụ</sub></td>
    <td align="center" width="16%"><h3>10</h3><sub>user story</sub></td>
    <td align="center" width="16%"><h3>44</h3><sub>test tự động</sub></td>
    <td align="center" width="16%"><h3>17 / 17</h3><sub>use case có test</sub></td>
  </tr>
</table>

## Các tài liệu liên kết với nhau thế nào

```mermaid
flowchart LR
    A["1. Tổng quan<br/>mục tiêu, phạm vi"] --> B["2. Quy trình<br/>luồng, vòng đời"]
    B --> C["3. Use case<br/>17 đặc tả"]
    C --> D["4. Quy tắc<br/>BR-01 … BR-61"]
    C --> E["5. User story<br/>Given / When / Then"]
    D --> E
    C --> F["6. Dữ liệu<br/>ERD, từ điển"]
    E --> G["8. Truy vết<br/>code và test"]
    D --> G
    G --> H["9. Rà soát<br/>lỗ hổng, điểm mở"]
    I["7. Phi chức năng"] --> G
```

## Mục lục

| # | Tài liệu | Đọc khi muốn biết |
|:-:|---|---|
| 1 | [Tổng quan và phạm vi](01-tong-quan.md) | Hệ thống giải quyết vấn đề gì, cho ai, làm gì và không làm gì |
| 2 | [Quy trình nghiệp vụ](02-quy-trinh.md) | Một bưu gửi đi qua những bước nào; bưu gửi, túi, chuyến xe đổi trạng thái ra sao |
| 3 | [Đặc tả use case](03-dac-ta-use-case.md) | Từng chức năng chạy thế nào, khi nào bị từ chối |
| 4 | [Quy tắc nghiệp vụ](04-quy-tac-nghiep-vu.md) | Bảng giá, định tuyến, phân quyền, chuyển hoàn, thu hộ, bàn giao |
| 5 | [User story và tiêu chí chấp nhận](05-user-story.md) | Thế nào thì coi là làm đúng, test nào chứng minh |
| 6 | [Dữ liệu](06-du-lieu.md) | Các bảng, quan hệ, ý nghĩa từng trường |
| 7 | [Yêu cầu phi chức năng](07-phi-chuc-nang.md) | Bảo mật, riêng tư, toàn vẹn dữ liệu, hiệu năng |
| 8 | [Ma trận truy vết](08-truy-vet.md) | Một use case nằm ở màn hình nào, code nào, test nào |
| 9 | [Nhật ký rà soát](09-ra-soat.md) | Đã tìm ra lỗ hổng gì, xử lý thế nào, còn gì để làm tiếp |

## Đọc nhanh trong 5 phút

1. Mục 1.2 trong [Tổng quan](01-tong-quan.md): 5 mục tiêu và cách đo.
2. Sơ đồ 2.1 trong [Quy trình](02-quy-trinh.md): toàn bộ hành trình của một bưu gửi.
3. [UC-17 Đối soát tiền thu hộ](03-dac-ta-use-case.md#uc-17-đối-soát-tiền-thu-hộ): một use case đầy đủ từ đầu đến cuối.
4. [Nhật ký rà soát](09-ra-soat.md): các lỗ hổng tìm được khi đối chiếu tài liệu với hệ thống thật.

## Quy ước

- `UC-xx` use case, `BR-xx` quy tắc nghiệp vụ, `US-xx` user story, `NFR-xx` yêu cầu phi chức năng.
- Trạng thái viết nghiêng như *Chờ thu gom* là nhãn người dùng thấy trên màn hình.
- Tên class, hàm trong code đặt trong `dấu code`, để người đọc kỹ thuật tìm ngay chỗ thực thi.

<sub>Phiên bản 1.1 · cập nhật 11/12/2026 · <a href="../../README.md">về README dự án</a></sub>
