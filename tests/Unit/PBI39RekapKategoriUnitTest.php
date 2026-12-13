<?php

namespace Tests\Unit;

use App\Services\RekapKategoriService;
use App\Services\RekapService;
use Tests\TestCase;

class PBI39RekapKategoriUnitTest extends TestCase
{
    protected RekapKategoriService $service;

    protected function setUp(): void
    {
        parent::setUp();
        $this->service = new RekapKategoriService(new RekapService);
    }

    public function test_percentage_calculation_rounding_and_zero_denominator(): void
    {
        $this->assertNull($this->service->calculatePercentage(0, 0));
        $this->assertSame('—', $this->service->formatPercentage(null));

        $this->assertSame(0.0, $this->service->calculatePercentage(0, 20));
        $this->assertSame('0%', $this->service->formatPercentage(0.0));

        // 1/3 -> 33,33% (TC39-32)
        $pct = $this->service->calculatePercentage(1, 3);
        $this->assertSame(33.33, $pct);
        $this->assertSame('33,33%', $this->service->formatPercentage($pct));

        // 10/20 -> 50% (TC39-05)
        $half = $this->service->calculatePercentage(10, 20);
        $this->assertSame(50.0, $half);
        $this->assertSame('50%', $this->service->formatPercentage($half));
    }

    public function test_weighted_overall_completion_formula_vs_simple_average(): void
    {
        // Kategori A: 1/1 selesai (100%), Kategori B: 0/9 selesai (0%)
        // Keseluruhan harus (1+0)/(1+9)*100% = 10%, bukan (100%+0%)/2 = 50% (TC39-06)
        $overall = $this->service->calculatePercentage(1, 10);
        $this->assertSame(10.0, $overall);
        $this->assertSame('10%', $this->service->formatPercentage($overall));
    }
}
