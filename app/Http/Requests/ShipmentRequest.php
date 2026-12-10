<?php

namespace App\Http\Requests;

use App\Enums\ServiceType;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class ShipmentRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        $phone = ['required', 'string', 'regex:/^0\d{9,10}$/'];
        $office = ['required', 'integer', Rule::exists('offices', 'id')->where('is_active', true)];

        return [
            'sender_name' => ['required', 'string', 'max:100'],
            'sender_phone' => $phone,
            'sender_address' => ['required', 'string', 'max:255'],
            'receiver_name' => ['required', 'string', 'max:100'],
            'receiver_phone' => $phone,
            'receiver_address' => ['required', 'string', 'max:255'],
            'origin_office_id' => $office,
            'destination_office_id' => $office,
            'weight_grams' => ['required', 'integer', 'min:1', 'max:50000'],
            'length_cm' => ['nullable', 'integer', 'min:0', 'max:200'],
            'width_cm' => ['nullable', 'integer', 'min:0', 'max:200'],
            'height_cm' => ['nullable', 'integer', 'min:0', 'max:200'],
            'service' => ['required', Rule::enum(ServiceType::class)],
            'content' => ['nullable', 'string', 'max:255'],
            'cod_amount' => ['nullable', 'integer', 'min:0', 'max:100000000'],
            'declared_value' => ['nullable', 'integer', 'min:0', 'max:100000000'],
            'note' => ['nullable', 'string', 'max:255'],
        ];
    }

    /** @return array<string, string> */
    public function attributes(): array
    {
        return [
            'sender_name' => 'tên người gửi',
            'sender_phone' => 'số điện thoại người gửi',
            'sender_address' => 'địa chỉ người gửi',
            'receiver_name' => 'tên người nhận',
            'receiver_phone' => 'số điện thoại người nhận',
            'receiver_address' => 'địa chỉ người nhận',
            'origin_office_id' => 'bưu cục gửi',
            'destination_office_id' => 'bưu cục phát',
            'weight_grams' => 'khối lượng',
            'service' => 'dịch vụ',
            'cod_amount' => 'tiền thu hộ',
            'declared_value' => 'giá trị khai báo',
        ];
    }

    /** @return array<string, string> */
    public function messages(): array
    {
        return [
            'required' => 'Vui lòng nhập :attribute.',
            'regex' => ':Attribute không hợp lệ.',
            'integer' => ':Attribute phải là số.',
            'min' => ':Attribute không hợp lệ.',
            'max' => ':Attribute vượt quá giới hạn.',
            'exists' => ':Attribute không tồn tại.',
        ];
    }
}
