<?php

declare(strict_types=1);

namespace Elmenofy\HijriEgypt\Tests\Unit;

use Elmenofy\HijriEgypt\Support\OrthodoxEaster;
use Elmenofy\HijriEgypt\Tests\TestCase;
use InvalidArgumentException;
use PHPUnit\Framework\Attributes\DataProvider;

class OrthodoxEasterTest extends TestCase
{
    /**
     * Coptic/Orthodox Easter Sundays, cross-checked against timeanddate.com
     * and truecalendar.com.
     *
     * @return array<string, array{0: int, 1: string}>
     */
    public static function easterDates(): array
    {
        return [
            '2021' => [2021, '2021-05-02'],
            '2022' => [2022, '2022-04-24'],
            '2023' => [2023, '2023-04-16'],
            '2024' => [2024, '2024-05-05'],
            '2025' => [2025, '2025-04-20'],
            '2026' => [2026, '2026-04-12'],
            '2027' => [2027, '2027-05-02'],
            '2028' => [2028, '2028-04-16'],
            '2029' => [2029, '2029-04-08'],
            '2030' => [2030, '2030-04-28'],
        ];
    }

    #[DataProvider('easterDates')]
    public function test_orthodox_easter_matches_the_published_dates(int $year, string $expected): void
    {
        [$y, $m, $d] = OrthodoxEaster::gregorianDate($year);

        $this->assertSame($expected, sprintf('%04d-%02d-%02d', $y, $m, $d));
    }

    #[DataProvider('easterDates')]
    public function test_easter_always_lands_on_a_sunday(int $year, string $expected): void
    {
        $this->assertSame('Sunday', date('l', strtotime($expected)));
    }

    public function test_sham_el_nessim_is_the_following_monday(): void
    {
        $this->assertSame([2026, 4, 13], OrthodoxEaster::shamElNessim(2026));
        $this->assertSame([2027, 5, 3], OrthodoxEaster::shamElNessim(2027));
    }

    public function test_years_outside_the_supported_window_are_rejected(): void
    {
        $this->expectException(InvalidArgumentException::class);

        OrthodoxEaster::gregorianDate(2100);
    }
}
