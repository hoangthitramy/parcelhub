<?php

namespace Tests;

use App\Enums\ServiceType;
use App\Models\Office;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Foundation\Testing\TestCase as BaseTestCase;

abstract class TestCase extends BaseTestCase
{
    use RefreshDatabase;

    /** Mạng lưới 12 bưu cục và tài khoản mẫu (không có dữ liệu hoạt động). */
    protected bool $seed = true;

    protected function office(string $code): Office
    {
        return Office::where('code', $code)->firstOrFail();
    }

    protected function user(string $email): User
    {
        return User::where('email', $email.'@parcelhub.test')->firstOrFail();
    }

    /** @return array<string, mixed> */
    protected function shipmentInput(string $from = 'HN-CG', string $to = 'HCM-Q1', array $overrides = []): array
    {
        return array_merge([
            'sender_name' => 'Nguyễn Văn An',
            'sender_phone' => '0912345678',
            'sender_address' => '12 Trần Thái Tông, Cầu Giấy, Hà Nội',
            'receiver_name' => 'Trần Thị Bình',
            'receiver_phone' => '0987654321',
            'receiver_address' => '45 Lê Lợi, Quận 1, TP.HCM',
            'origin_office_id' => $this->office($from)->id,
            'destination_office_id' => $this->office($to)->id,
            'weight_grams' => 1200,
            'length_cm' => 20,
            'width_cm' => 15,
            'height_cm' => 10,
            'service' => ServiceType::Standard->value,
            'cod_amount' => 0,
            'declared_value' => 0,
        ], $overrides);
    }
}
