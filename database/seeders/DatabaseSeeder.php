<?php

namespace Database\Seeders;

use App\Enums\Role;
use App\Models\NetworkLink;
use App\Models\Office;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        $this->seedNetwork();
        $this->seedUsers();

        if (! app()->environment('testing')) {
            $this->call(DemoActivitySeeder::class);
        }
    }

    private function seedNetwork(): void
    {
        $offices = [
            // code, tên, loại, tỉnh, miền
            ['HUB-HN', 'Trung tâm khai thác Hà Nội', 'hub', 'Hà Nội', 'north'],
            ['HUB-DN', 'Trung tâm khai thác Đà Nẵng', 'hub', 'Đà Nẵng', 'central'],
            ['HUB-HCM', 'Trung tâm khai thác TP.HCM', 'hub', 'TP. Hồ Chí Minh', 'south'],
            ['HN-CG', 'Bưu cục Cầu Giấy', 'post_office', 'Hà Nội', 'north'],
            ['HN-HK', 'Bưu cục Hoàn Kiếm', 'post_office', 'Hà Nội', 'north'],
            ['HP-LC', 'Bưu cục Lê Chân', 'post_office', 'Hải Phòng', 'north'],
            ['TH-TP', 'Bưu cục TP. Thanh Hóa', 'post_office', 'Thanh Hóa', 'north'],
            ['DN-HC', 'Bưu cục Hải Châu', 'post_office', 'Đà Nẵng', 'central'],
            ['HUE-TP', 'Bưu cục TP. Huế', 'post_office', 'Huế', 'central'],
            ['HCM-Q1', 'Bưu cục Quận 1', 'post_office', 'TP. Hồ Chí Minh', 'south'],
            ['HCM-TD', 'Bưu cục Thủ Đức', 'post_office', 'TP. Hồ Chí Minh', 'south'],
            ['CT-NK', 'Bưu cục Ninh Kiều', 'post_office', 'Cần Thơ', 'south'],
        ];

        foreach ($offices as [$code, $name, $type, $province, $region]) {
            Office::create(compact('code', 'name', 'type', 'province', 'region') + [
                'address' => $name.', '.$province,
            ]);
        }

        // Tuyến hai chiều: [từ, đến, km, giờ]
        $links = [
            ['HUB-HN', 'HUB-DN', 764, 14],
            ['HUB-DN', 'HUB-HCM', 850, 16],
            ['HUB-HN', 'HUB-HCM', 1650, 32], // tuyến thẳng nhưng chậm hơn đi qua Đà Nẵng
            ['HN-CG', 'HUB-HN', 12, 1],
            ['HN-HK', 'HUB-HN', 15, 1],
            ['HP-LC', 'HUB-HN', 105, 2.5],
            ['TH-TP', 'HUB-HN', 155, 3.5],
            ['DN-HC', 'HUB-DN', 8, 0.5],
            ['HUE-TP', 'HUB-DN', 95, 2.5],
            ['HCM-Q1', 'HUB-HCM', 10, 1],
            ['HCM-TD', 'HUB-HCM', 18, 1],
            ['CT-NK', 'HUB-HCM', 170, 4],
        ];

        $id = Office::pluck('id', 'code');
        foreach ($links as [$from, $to, $km, $hours]) {
            foreach ([[$from, $to], [$to, $from]] as [$a, $b]) {
                NetworkLink::create([
                    'from_office_id' => $id[$a],
                    'to_office_id' => $id[$b],
                    'distance_km' => $km,
                    'transit_hours' => $hours,
                ]);
            }
        }
    }

    private function seedUsers(): void
    {
        $office = Office::pluck('id', 'code');

        $users = [
            ['Quản trị hệ thống', 'admin@parcelhub.test', Role::Admin, null],
            ['Nguyễn Minh Anh', 'khachhang@parcelhub.test', Role::Customer, null],
            ['Trần Thu Hà', 'tiepnhan@parcelhub.test', Role::Receptionist, 'HN-CG'],
            ['Lê Văn Nam', 'buuta@parcelhub.test', Role::Postman, 'HN-CG'],
            ['Phạm Quốc Bảo', 'buucuc@parcelhub.test', Role::HubStaff, 'HUB-HN'],
            ['Đỗ Mạnh Hùng', 'taixe@parcelhub.test', Role::Driver, null],
            // Nhân sự các bưu cục khác, dùng cho dữ liệu mẫu.
            ['Vũ Thị Lan', 'tiepnhan.q1@parcelhub.test', Role::Receptionist, 'HCM-Q1'],
            ['Hoàng Đức Long', 'buuta.q1@parcelhub.test', Role::Postman, 'HCM-Q1'],
            ['Ngô Thanh Tâm', 'buuta.hc@parcelhub.test', Role::Postman, 'DN-HC'],
            ['Bùi Gia Huy', 'buucuc.cg@parcelhub.test', Role::HubStaff, 'HN-CG'],
            ['Đặng Khánh Linh', 'buucuc.dn@parcelhub.test', Role::HubStaff, 'HUB-DN'],
            ['Mai Hoàng Phúc', 'buucuc.hcm@parcelhub.test', Role::HubStaff, 'HUB-HCM'],
            ['Trịnh Bảo Ngọc', 'buucuc.q1@parcelhub.test', Role::HubStaff, 'HCM-Q1'],
            ['Lý Thành Đạt', 'buucuc.hc@parcelhub.test', Role::HubStaff, 'DN-HC'],
            ['Phan Văn Tài', 'taixe2@parcelhub.test', Role::Driver, null],
        ];

        // Không dùng factory ở đây: image Docker cài --no-dev nên không có Faker.
        $password = Hash::make('password');
        foreach ($users as $i => [$name, $email, $role, $officeCode]) {
            User::create([
                'name' => $name,
                'email' => $email,
                'phone' => sprintf('09%08d', 12345678 + $i * 1111111),
                'role' => $role,
                'office_id' => $officeCode ? $office[$officeCode] : null,
                'password' => $password,
            ]);
        }
    }
}
