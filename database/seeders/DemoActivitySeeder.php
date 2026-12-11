<?php

namespace Database\Seeders;

use App\Enums\Role;
use App\Enums\ServiceType;
use App\Enums\ShipmentStatus;
use App\Enums\TripStatus;
use App\Models\Incident;
use App\Models\NetworkLink;
use App\Models\Office;
use App\Models\Shipment;
use App\Models\Trip;
use App\Models\User;
use App\Services\AssignmentService;
use App\Services\CodService;
use App\Services\HubService;
use App\Services\PostmanService;
use App\Services\ShipmentService;
use App\Services\TripService;
use Carbon\CarbonImmutable;
use Illuminate\Database\Seeder;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;

/**
 * Sinh dữ liệu hoạt động 14 ngày gần nhất bằng chính các service nghiệp vụ,
 * để báo cáo và lịch sử hành trình giống vận hành thật.
 */
class DemoActivitySeeder extends Seeder
{
    private const ENDPOINTS = ['HN-CG', 'HCM-Q1', 'DN-HC'];

    private const NAMES = [
        'Nguyễn Văn An', 'Trần Thị Bình', 'Lê Hoàng Cường', 'Phạm Thu Dung', 'Hoàng Minh Đức',
        'Vũ Ngọc Hân', 'Đặng Quang Huy', 'Bùi Thị Kim', 'Đỗ Tuấn Kiệt', 'Ngô Bảo Linh',
        'Dương Thanh Mai', 'Lý Gia Nghĩa', 'Trịnh Hồng Nhung', 'Phan Đức Phong', 'Võ Thị Quỳnh',
    ];

    private const STREETS = [
        'HN-CG' => ['12 Trần Thái Tông, Cầu Giấy, Hà Nội', '88 Xuân Thủy, Cầu Giấy, Hà Nội', '25 Nguyễn Khang, Cầu Giấy, Hà Nội'],
        'HCM-Q1' => ['45 Lê Lợi, Quận 1, TP.HCM', '120 Nguyễn Huệ, Quận 1, TP.HCM', '9 Pasteur, Quận 1, TP.HCM'],
        'HP-LC' => ['34 Tô Hiệu, Lê Chân, Hải Phòng', '102 Lạch Tray, Ngô Quyền, Hải Phòng'],
        'TH-TP' => ['18 Lê Lợi, TP. Thanh Hóa', '76 Quang Trung, TP. Thanh Hóa'],
        'DN-HC' => ['60 Bạch Đằng, Hải Châu, Đà Nẵng', '210 Lê Duẩn, Hải Châu, Đà Nẵng', '15 Trần Phú, Hải Châu, Đà Nẵng'],
    ];

    private Collection $offices;

    private User $admin;

    private User $customer;

    /** @var list<string> Bưu gửi giữ lại chưa phát, để bưu tá demo có việc. */
    private array $held = [];

    public function __construct(
        private readonly ShipmentService $shipments,
        private readonly AssignmentService $assignments,
        private readonly PostmanService $postmen,
        private readonly HubService $hub,
        private readonly TripService $trips,
        private readonly CodService $cod,
    ) {}

    public function run(): void
    {
        mt_srand(2026);
        $this->offices = Office::all()->keyBy('code');
        $this->admin = User::where('role', Role::Admin)->firstOrFail();
        $this->customer = User::where('email', 'khachhang@parcelhub.test')->firstOrFail();
        $demoDriver = User::where('email', 'taixe@parcelhub.test')->firstOrFail();

        $now = CarbonImmutable::now()->startOfHour();
        $clock = $now->subDays(13)->setTime(8, 0);

        // Mỗi sáng nhận một lô hàng mới; mạng lưới xử lý theo ca 6 giờ.
        while ($clock->lte($now->subHours(12))) {
            $this->travel($clock);
            if ($clock->hour === 8) {
                $this->createBatch(mt_rand(5, 9));
            }
            if ($clock->hour === 8 && $clock->isSameDay($now->subDays(2))) {
                $receptionist = User::where('email', 'tiepnhan.q1@parcelhub.test')->firstOrFail();
                foreach ([ServiceType::Express, ServiceType::Standard] as $service) {
                    $this->held[] = $this->shipments->create($this->fakeInput('HCM-Q1', 'HN-CG', $service), $receptionist)->code;
                }
            }
            if ($clock->addHours(6)->gt($now->subHours(12))) {
                // Ca thường cuối cùng: gửi hàng từ quầy Cầu Giấy để kịp về trung tâm Hà Nội ở ca sau.
                $receptionist = User::where('email', 'tiepnhan@parcelhub.test')->firstOrFail();
                foreach (['HP-LC', 'TH-TP', 'HCM-Q1', 'DN-HC'] as $to) {
                    $this->shipments->create($this->fakeInput('HN-CG', $to), $receptionist);
                }
            }
            $this->runShift();
            // Cuối ca chiều bưu tá nộp tiền thu hộ; tối hôm qua bỏ qua để bưu tá demo còn tiền đang giữ.
            if ($clock->hour === 14 && $clock->lt($now->subHours(30))) {
                $this->remitCod($clock->setTime(19, 30));
            }
            $clock = $clock->addHours(6);
        }

        // Ca cuối dừng giữa chừng để mỗi tài khoản demo có sẵn việc cần làm.
        $this->travel($clock);
        $this->runShift(final: true, driver: $demoDriver);
        $this->travel($now->subMinutes(40));

        $pickup = $this->shipments->create($this->fakeInput('HN-CG', 'HCM-Q1'), $this->customer);
        $this->assignments->assignPickup($pickup, $this->postmanAt($pickup->origin_office_id), $this->admin);
        $this->shipments->create($this->fakeInput('HN-CG', 'DN-HC', ServiceType::Express), $this->customer);

        Carbon::setTestNow();
        CarbonImmutable::setTestNow();
    }

    private function createBatch(int $count): void
    {
        for ($i = 0; $i < $count; $i++) {
            [$from, $to] = $this->randomPair();
            $atCounter = mt_rand(1, 100) <= 40 && $from !== 'DN-HC';
            $actor = $atCounter
                ? User::where('role', Role::Receptionist)->where('office_id', $this->offices[$from]->id)->first()
                : $this->customer;

            $this->shipments->create($this->fakeInput($from, $to), $actor);
        }
    }

    /** Một ca làm việc: mọi bưu gửi chưa kết thúc tiến thêm một bước. */
    private function runShift(bool $final = false, ?User $driver = null): void
    {
        $base = CarbonImmutable::now();
        $at = fn (int $minutes) => $this->travel($base->addMinutes($minutes));

        foreach (Shipment::where('status', ShipmentStatus::Created)->get() as $s) {
            $postman = $this->postmanAt($s->origin_office_id);
            $at(mt_rand(0, 20));
            $task = $this->assignments->assignPickup($s, $postman, $this->admin);
            $at(mt_rand(30, 100));
            $this->postmen->completePickup($task, $postman);
        }

        foreach (Shipment::where('status', ShipmentStatus::PickedUp)->get() as $s) {
            $at(mt_rand(110, 130));
            $this->hub->receiveShipment($s->code, $this->staffAt($s->origin_office_id));
        }

        $hubHn = $this->offices['HUB-HN']->id;
        $this->arriveDueTrips($base->addMinutes(150), receiveAt: fn (Trip $t) => ! $final || $t->to_office_id !== $hubHn);

        $atOffice = Shipment::where('status', ShipmentStatus::AtOffice)->get();

        foreach ($atOffice->filter->isAtDestination() as $s) {
            if (! $final && in_array($s->code, $this->held, true)) {
                continue;
            }
            $postman = $this->postmanAt($s->destination_office_id);
            $at(mt_rand(160, 175));
            $task = $this->assignments->assignDelivery($s, $postman, $this->admin);

            if ($final) {
                continue; // để bưu tá demo tự bấm phát
            }
            $at(mt_rand(200, 340));
            if (mt_rand(1, 100) <= 14) {
                $this->postmen->failDelivery($task, $postman, array_rand(PostmanService::FAILURE_REASONS));
            } else {
                $this->postmen->deliver($task, $postman);
            }
        }

        $moving = $atOffice->reject->isAtDestination();
        if ($final) {
            // Hàng tại trung tâm Hà Nội để lại cho nhân viên demo chia chọn.
            $moving = $moving->reject(fn (Shipment $s) => $s->current_office_id === $hubHn);
        }
        $this->dispatch($moving, $base->addMinutes(180), depart: ! $final, driver: $driver);
        $this->travel($base);
    }

    /**
     * Đóng túi theo điểm đến kế tiếp, lập chuyến, bàn giao và cho xe chạy.
     *
     * @param  Collection<int, Shipment>  $candidates
     */
    private function dispatch(Collection $candidates, CarbonImmutable $from, bool $depart = true, ?User $driver = null): void
    {
        $groups = $candidates->groupBy(fn (Shipment $s) => $s->current_office_id.'>'.$s->nextHopId());

        foreach ($groups as $key => $group) {
            [$fromId, $toId] = array_map('intval', explode('>', $key));
            $staff = $this->staffAt($fromId);
            $this->travel($from->addMinutes(mt_rand(0, 25)));

            $bag = $this->hub->openBag($staff->office, $toId, $staff);
            foreach ($group as $s) {
                $this->hub->addToBag($bag, $s->code, $staff);
            }
            $this->hub->sealBag($bag, $staff);

            $tripDriver = $driver ?? User::where('role', Role::Driver)->inRandomOrder()->first();
            $trip = $this->assignments->scheduleTrip($fromId, $toId, $tripDriver, $this->plate(), now()->addHour(), $this->admin);
            $this->hub->handOver($bag, $trip, $staff);

            if (! $depart) {
                continue;
            }

            $this->travel(CarbonImmutable::now()->addMinutes(mt_rand(30, 50)));
            $this->trips->depart($trip, $tripDriver);

            if (mt_rand(1, 100) <= 12) {
                $this->travel(CarbonImmutable::now()->addMinutes(mt_rand(40, 120)));
                $this->trips->reportIncident($trip, $tripDriver, array_rand(Incident::TYPES), mt_rand(2, 8) * 15, 'Tài xế báo cáo trên đường');
            }
        }
    }

    /** Các chuyến đã đủ thời gian chạy (cộng thời gian trễ do sự cố) thì đến nơi và nhập túi. */
    private function arriveDueTrips(CarbonImmutable $deadline, callable $receiveAt): void
    {
        $trips = Trip::with('incidents')->where('status', TripStatus::InTransit)->get();

        foreach ($trips as $trip) {
            $hours = (float) NetworkLink::where('from_office_id', $trip->from_office_id)
                ->where('to_office_id', $trip->to_office_id)->value('transit_hours');
            $eta = $trip->departed_at->addMinutes((int) ($hours * 60) + (int) $trip->incidents->sum('delay_minutes'));

            if ($eta->gt($deadline)) {
                continue;
            }

            $this->travel(CarbonImmutable::instance($eta)->addMinutes(mt_rand(0, 15)));
            $this->trips->arrive($trip, $trip->driver);

            if ($receiveAt($trip)) {
                $this->travel(CarbonImmutable::now()->addMinutes(mt_rand(15, 35)));
                foreach ($trip->bags as $bag) {
                    $this->hub->receiveBag($bag, $this->staffAt($trip->to_office_id));
                }
            }
        }
    }

    /** @return array<string, mixed> */
    private function fakeInput(string $from, string $to, ?ServiceType $service = null): array
    {
        $sender = self::NAMES[array_rand(self::NAMES)];
        $receiver = self::NAMES[array_rand(self::NAMES)];
        $cod = mt_rand(1, 100) <= 45 ? mt_rand(2, 30) * 50_000 : 0;
        $contents = ['Quần áo', 'Sách', 'Mỹ phẩm', 'Phụ kiện điện thoại', 'Đồ gia dụng', 'Giày dép', 'Thực phẩm khô'];

        return [
            'sender_name' => $sender,
            'sender_phone' => '09'.mt_rand(10000000, 99999999),
            'sender_address' => self::STREETS[$from][array_rand(self::STREETS[$from])],
            'receiver_name' => $receiver,
            'receiver_phone' => '03'.mt_rand(10000000, 99999999),
            'receiver_address' => self::STREETS[$to][array_rand(self::STREETS[$to])],
            'origin_office_id' => $this->offices[$from]->id,
            'destination_office_id' => $this->offices[$to]->id,
            'weight_grams' => mt_rand(2, 60) * 100,
            'length_cm' => mt_rand(10, 40),
            'width_cm' => mt_rand(10, 30),
            'height_cm' => mt_rand(5, 20),
            'service' => ($service ?? (mt_rand(1, 100) <= 30 ? ServiceType::Express : ServiceType::Standard))->value,
            'content' => $contents[array_rand($contents)],
            'cod_amount' => $cod,
            'declared_value' => $cod > 1_000_000 ? $cod : 0,
        ];
    }

    /** @return array{string, string} */
    private function randomPair(): array
    {
        $from = self::ENDPOINTS[array_rand(self::ENDPOINTS)];
        do {
            $to = self::ENDPOINTS[array_rand(self::ENDPOINTS)];
        } while ($to === $from);

        return [$from, $to];
    }

    private function remitCod(CarbonImmutable $at): void
    {
        $collectors = Shipment::codHeld()->distinct()->pluck('cod_collected_by');

        foreach (User::whereKey($collectors)->get() as $i => $postman) {
            $this->travel($at->addMinutes($i * 7 + mt_rand(0, 5)));
            $amount = (int) Shipment::codHeld()->where('cod_collected_by', $postman->id)->sum('cod_amount');
            $this->cod->remit($postman, $this->staffAt($postman->office_id), $amount);
        }
    }

    private function postmanAt(int $officeId): User
    {
        return User::where('role', Role::Postman)->where('office_id', $officeId)->orderBy('id')->firstOrFail();
    }

    private function staffAt(int $officeId): User
    {
        return User::where('role', Role::HubStaff)->where('office_id', $officeId)->orderBy('id')->firstOrFail();
    }

    private function plate(): string
    {
        return mt_rand(29, 51).'C-'.mt_rand(100, 999).'.'.mt_rand(10, 99);
    }

    private function travel(CarbonImmutable $at): void
    {
        Carbon::setTestNow($at);
        CarbonImmutable::setTestNow($at);
    }
}
