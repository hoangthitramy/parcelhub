<?php

namespace App\Services;

use App\Enums\ServiceType;
use App\Models\Office;

/**
 * Bảng giá theo vùng + khối lượng quy đổi, cộng phí thu hộ và bảo hiểm.
 *
 * Khối lượng tính cước = max(khối lượng thực, khối lượng quy đổi L×W×H/6000).
 * Giá = giá 500 g đầu + giá mỗi 500 g tiếp theo, theo vùng (nội tỉnh / nội miền / liên miền).
 */
class FeeCalculator
{
    /** [giá 500 g đầu, giá mỗi 500 g tiếp] theo vùng, đơn vị đồng. */
    public const TARIFF = [
        'intra_province' => [16_500, 2_500],
        'intra_region' => [22_000, 3_500],
        'inter_region' => [30_000, 5_000],
    ];

    public const ZONE_LABELS = [
        'intra_province' => 'Nội tỉnh',
        'intra_region' => 'Nội miền',
        'inter_region' => 'Liên miền',
    ];

    public const EXPRESS_MULTIPLIER = 1.5;

    public const VOLUMETRIC_DIVISOR = 6000; // cm³ mỗi kg

    public const COD_RATE = 0.01;

    public const COD_MIN_FEE = 10_000;

    public const INSURANCE_RATE = 0.005;

    public const INSURANCE_THRESHOLD = 1_000_000;

    /**
     * @return array{zone:string, chargeable_weight_grams:int, shipping_fee:int, cod_fee:int, insurance_fee:int, total_fee:int}
     */
    public function calculate(
        Office $origin,
        Office $destination,
        int $weightGrams,
        int $lengthCm,
        int $widthCm,
        int $heightCm,
        ServiceType $service,
        int $codAmount = 0,
        int $declaredValue = 0,
    ): array {
        $zone = $this->zone($origin, $destination);
        $chargeable = max($weightGrams, $this->volumetricGrams($lengthCm, $widthCm, $heightCm));

        [$first, $step] = self::TARIFF[$zone];
        $extraSteps = (int) max(0, ceil(($chargeable - 500) / 500));
        $shipping = $first + $extraSteps * $step;

        if ($service === ServiceType::Express) {
            $shipping = $this->roundUpTo500($shipping * self::EXPRESS_MULTIPLIER);
        }

        $codFee = $codAmount > 0
            ? $this->roundUpTo500(max(self::COD_MIN_FEE, $codAmount * self::COD_RATE))
            : 0;

        $insuranceFee = $declaredValue >= self::INSURANCE_THRESHOLD
            ? $this->roundUpTo500($declaredValue * self::INSURANCE_RATE)
            : 0;

        return [
            'zone' => $zone,
            'chargeable_weight_grams' => $chargeable,
            'shipping_fee' => $shipping,
            'cod_fee' => $codFee,
            'insurance_fee' => $insuranceFee,
            'total_fee' => $shipping + $codFee + $insuranceFee,
        ];
    }

    public function zone(Office $origin, Office $destination): string
    {
        if ($origin->province === $destination->province) {
            return 'intra_province';
        }

        return $origin->region === $destination->region ? 'intra_region' : 'inter_region';
    }

    public function volumetricGrams(int $length, int $width, int $height): int
    {
        return (int) ceil($length * $width * $height * 1000 / self::VOLUMETRIC_DIVISOR);
    }

    private function roundUpTo500(float $amount): int
    {
        return (int) (ceil($amount / 500) * 500);
    }
}
