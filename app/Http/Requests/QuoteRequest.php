<?php

namespace App\Http\Requests;

use App\Enums\ServiceType;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class QuoteRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        $office = ['required', 'integer', Rule::exists('offices', 'id')->where('is_active', true)];

        return [
            'origin_office_id' => $office,
            'destination_office_id' => $office,
            'weight_grams' => ['required', 'integer', 'min:1', 'max:50000'],
            'length_cm' => ['nullable', 'integer', 'min:0', 'max:200'],
            'width_cm' => ['nullable', 'integer', 'min:0', 'max:200'],
            'height_cm' => ['nullable', 'integer', 'min:0', 'max:200'],
            'service' => ['required', Rule::enum(ServiceType::class)],
            'cod_amount' => ['nullable', 'integer', 'min:0', 'max:100000000'],
            'declared_value' => ['nullable', 'integer', 'min:0', 'max:100000000'],
        ];
    }

    /** @return array<string, string> */
    public function messages(): array
    {
        return ['required' => 'Vui lòng nhập đủ thông tin.'];
    }
}
