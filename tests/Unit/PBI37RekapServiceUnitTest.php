<?php

namespace Tests\Unit;

use App\Services\RekapService;
use Carbon\CarbonImmutable;
use Tests\TestCase;

class PBI37RekapServiceUnitTest extends TestCase
{
    protected RekapService $service;

    protected function setUp(): void
    {
        parent::setUp();
        $this->service = new RekapService;
    }

    protected function tearDown(): void
    {
        CarbonImmutable::setTestNow();
        parent::tearDown();
    }

    public function test_default_period_starts_at_first_day_of_month_and_ends_today_in_wib(): void
    {
        // Simulasi waktu UTC 2026-11-01 20:00:00 = 2026-11-02 03:00:00 WIB
        $utcTime = CarbonImmutable::create(2026, 11, 1, 20, 0, 0, 'UTC');
        $period = $this->service->getDefaultPeriod($utcTime);

        $this->assertSame('2026-11-01', $period['tanggal_mulai']);
        $this->assertSame('2026-11-02', $period['tanggal_akhir']);
    }

    public function test_default_period_on_first_day_of_month_in_wib_produces_single_day_period(): void
    {
        $wibTime = CarbonImmutable::create(2026, 10, 1, 8, 30, 0, 'Asia/Jakarta');
        $period = $this->service->getDefaultPeriod($wibTime);

        $this->assertSame('2026-10-01', $period['tanggal_mulai']);
        $this->assertSame('2026-10-01', $period['tanggal_akhir']);
    }

    public function test_period_boundaries_wib_converted_to_utc_correctly(): void
    {
        $bounds = $this->service->buildPeriodBoundaries('2026-10-01', '2026-10-31', 'UTC');

        $this->assertSame('2026-10-01 00:00:00', $bounds['start_wib']->format('Y-m-d H:i:s'));
        $this->assertSame('2026-11-01 00:00:00', $bounds['end_exclusive_wib']->format('Y-m-d H:i:s'));
        $this->assertSame('2026-09-30 17:00:00', $bounds['start_sql']);
        $this->assertSame('2026-10-31 17:00:00', $bounds['end_exclusive_sql']);
    }

    public function test_single_day_period_boundaries_cover_full_wib_day(): void
    {
        $bounds = $this->service->buildPeriodBoundaries('2026-10-15', '2026-10-15', 'UTC');

        $this->assertSame('2026-10-14 17:00:00', $bounds['start_sql']);
        $this->assertSame('2026-10-15 17:00:00', $bounds['end_exclusive_sql']);
    }

    public function test_calendar_date_validation_rejects_invalid_formats_and_dates(): void
    {
        $this->assertTrue($this->service->isValidCalendarDate('2026-10-31'));
        $this->assertTrue($this->service->isValidCalendarDate('2024-02-29')); // kabisat

        $this->assertFalse($this->service->isValidCalendarDate('abc'));
        $this->assertFalse($this->service->isValidCalendarDate('2026-02-30'));
        $this->assertFalse($this->service->isValidCalendarDate('2026-02-29')); // bukan kabisat
        $this->assertFalse($this->service->isValidCalendarDate('2026-13-01'));
        $this->assertFalse($this->service->isValidCalendarDate('31-10-2026'));
        $this->assertFalse($this->service->isValidCalendarDate(''));
        $this->assertFalse($this->service->isValidCalendarDate(null));
    }

    public function test_validate_period_input_handles_missing_invalid_and_reversed_dates(): void
    {
        $emptyStart = $this->service->validatePeriodInput('', '2026-10-31', true);
        $this->assertFalse($emptyStart['valid']);
        $this->assertArrayHasKey('tanggal_mulai', $emptyStart['errors']);

        $emptyEnd = $this->service->validatePeriodInput('2026-10-01', '', true);
        $this->assertFalse($emptyEnd['valid']);
        $this->assertArrayHasKey('tanggal_akhir', $emptyEnd['errors']);

        $invalidDate = $this->service->validatePeriodInput('abc', '2026-02-30', true);
        $this->assertFalse($invalidDate['valid']);
        $this->assertArrayHasKey('tanggal_mulai', $invalidDate['errors']);
        $this->assertArrayHasKey('tanggal_akhir', $invalidDate['errors']);

        $reversed = $this->service->validatePeriodInput('2026-10-31', '2026-10-01', true);
        $this->assertFalse($reversed['valid']);
        $this->assertArrayHasKey('tanggal_mulai', $reversed['errors']);

        $singleDay = $this->service->validatePeriodInput('2026-10-15', '2026-10-15', true);
        $this->assertTrue($singleDay['valid']);
        $this->assertSame('2026-10-15', $singleDay['tanggal_mulai']);
        $this->assertSame('2026-10-15', $singleDay['tanggal_akhir']);
    }

    public function test_completion_percentage_calculation_rounding_and_zero_total(): void
    {
        // Total nol -> null dan "—" (AC37-11)
        $this->assertNull($this->service->calculateCompletionPercentage(0, 0));
        $this->assertSame('—', $this->service->formatCompletionPercentage(0, 0));

        // 4 dari 10 (termasuk ditolak) -> 40% (TC37-03)
        $this->assertSame(40.0, $this->service->calculateCompletionPercentage(4, 10));
        $this->assertSame('40%', $this->service->formatCompletionPercentage(4, 10));

        // 1 dari 3 -> 33,33% (TC37-28)
        $this->assertSame(33.33, $this->service->calculateCompletionPercentage(1, 3));
        $this->assertSame('33,33%', $this->service->formatCompletionPercentage(1, 3));

        // 2 dari 3 -> 66,67%
        $this->assertSame(66.67, $this->service->calculateCompletionPercentage(2, 3));
        $this->assertSame('66,67%', $this->service->formatCompletionPercentage(2, 3));

        // 1 dari 8 -> 12,5%
        $this->assertSame(12.5, $this->service->calculateCompletionPercentage(1, 8));
        $this->assertSame('12,5%', $this->service->formatCompletionPercentage(1, 8));

        // 0 selesai dari 5 laporan -> 0%
        $this->assertSame(0.0, $this->service->calculateCompletionPercentage(0, 5));
        $this->assertSame('0%', $this->service->formatCompletionPercentage(0, 5));
    }
}
