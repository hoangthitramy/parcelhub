<?php

namespace Tests\Feature;

use App\Enums\ServiceType;
use App\Services\FeeCalculator;
use Tests\TestCase;

class FeeCalculatorTest extends TestCase
{
    private FeeCalculator $fees;

    protected function setUp(): void
    {
        parent::setUp();
        $this->fees = new FeeCalculator;
    }

    public function test_zone_depends_on_province_and_region(): void
    {
        $this->assertSame('intra_province', $this->fees->zone($this->office('HN-CG'), $this->office('HN-HK')));
        $this->assertSame('intra_region', $this->fees->zone($this->office('HN-CG'), $this->office('HP-LC')));
        $this->assertSame('inter_region', $this->fees->zone($this->office('HN-CG'), $this->office('HCM-Q1')));
    }

    public function test_first_500_grams_then_each_extra_step(): void
    {
        $calc = fn (int $grams) => $this->fees->calculate($this->office('HN-CG'), $this->office('HCM-Q1'), $grams, 0, 0, 0, ServiceType::Standard);

        $this->assertSame(30_000, $calc(500)['shipping_fee']);
        $this->assertSame(35_000, $calc(501)['shipping_fee']);
        $this->assertSame(40_000, $calc(1200)['shipping_fee']);
    }

    public function test_bulky_parcel_is_charged_by_volumetric_weight(): void
    {
        // 50 × 40 × 30 cm = 60 000 cm³ → 10 kg quy đổi, nặng hơn 2 kg thực tế.
        $quote = $this->fees->calculate($this->office('HN-CG'), $this->office('HN-HK'), 2000, 50, 40, 30, ServiceType::Standard);

        $this->assertSame(10_000, $quote['chargeable_weight_grams']);
        $this->assertSame(16_500 + 19 * 2_500, $quote['shipping_fee']);
    }

    public function test_express_cod_and_insurance_surcharges(): void
    {
        $quote = $this->fees->calculate($this->office('HN-CG'), $this->office('HP-LC'), 500, 0, 0, 0, ServiceType::Express, 300_000, 2_000_000);

        $this->assertSame(33_000, $quote['shipping_fee']);   // 22 000 × 1,5
        $this->assertSame(10_000, $quote['cod_fee']);        // 1% = 3 000, áp mức tối thiểu
        $this->assertSame(10_000, $quote['insurance_fee']);  // 0,5% của 2 000 000
        $this->assertSame(53_000, $quote['total_fee']);
    }

    public function test_no_insurance_below_threshold(): void
    {
        $quote = $this->fees->calculate($this->office('HN-CG'), $this->office('HP-LC'), 500, 0, 0, 0, ServiceType::Standard, 0, 999_000);

        $this->assertSame(0, $quote['insurance_fee']);
    }
}
