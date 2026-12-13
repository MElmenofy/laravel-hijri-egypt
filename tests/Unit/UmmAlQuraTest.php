<?php

declare(strict_types=1);

namespace Elmenofy\HijriEgypt\Tests\Unit;

use Elmenofy\HijriEgypt\Exceptions\InvalidHijriDate;
use Elmenofy\HijriEgypt\Exceptions\OutOfRangeException;
use Elmenofy\HijriEgypt\HijriDate;
use Elmenofy\HijriEgypt\Support\Gregorian;
use Elmenofy\HijriEgypt\Support\UmmAlQura;
use Elmenofy\HijriEgypt\Tests\TestCase;
use PHPUnit\Framework\Attributes\DataProvider;

class UmmAlQuraTest extends TestCase
{
    public function test_the_supported_range_is_the_documented_one(): void
    {
        $this->assertSame(['from' => '1937-03-14', 'to' => '2077-11-16'], UmmAlQura::gregorianRange());
        $this->assertSame(1356, UmmAlQura::MIN_YEAR);
        $this->assertSame(1500, UmmAlQura::MAX_YEAR);
        $this->assertSame('1937-03-14', HijriDate::parse('1356-01-01')->toGregorian()->format('Y-m-d'));
        $this->assertSame('2077-11-16', HijriDate::parse('1500-12-30')->toGregorian()->format('Y-m-d'));
    }

    /**
     * Reference conversions taken from ICU's CLDR "islamic-umalqura" calendar,
     * an independent implementation of the same official table. They are
     * checked in as a fixture so a change in this package's arithmetic cannot
     * pass unnoticed.
     *
     * @return array<string, array{0: int, 1: int, 2: int, 3: string}>
     */
    public static function referencePairs(): array
    {
        return [
        [1356, 1, 1, '1937-03-14'],
        [1356, 1, 29, '1937-04-11'],
        [1500, 12, 30, '2077-11-16'],
        [1500, 12, 1, '2077-10-18'],
        [1356, 1, 29, '1937-04-11'],
        [1356, 6, 1, '1937-08-08'],
        [1356, 6, 30, '1937-09-06'],
        [1356, 12, 1, '1938-02-02'],
        [1356, 12, 30, '1938-03-03'],
        [1363, 1, 1, '1943-12-28'],
        [1363, 1, 30, '1944-01-26'],
        [1363, 6, 1, '1944-05-24'],
        [1363, 6, 29, '1944-06-21'],
        [1363, 12, 1, '1944-11-17'],
        [1363, 12, 30, '1944-12-16'],
        [1370, 1, 1, '1950-10-13'],
        [1370, 1, 30, '1950-11-11'],
        [1370, 6, 1, '1951-03-09'],
        [1370, 6, 30, '1951-04-07'],
        [1370, 12, 1, '1951-09-03'],
        [1370, 12, 30, '1951-10-02'],
        [1377, 1, 1, '1957-07-29'],
        [1377, 1, 29, '1957-08-26'],
        [1377, 6, 1, '1957-12-22'],
        [1377, 6, 30, '1958-01-20'],
        [1377, 12, 1, '1958-06-19'],
        [1377, 12, 29, '1958-07-17'],
        [1384, 1, 1, '1964-05-13'],
        [1384, 1, 29, '1964-06-10'],
        [1384, 6, 1, '1964-10-07'],
        [1384, 6, 30, '1964-11-05'],
        [1384, 12, 1, '1965-04-03'],
        [1384, 12, 30, '1965-05-02'],
        [1391, 1, 1, '1971-02-27'],
        [1391, 1, 29, '1971-03-27'],
        [1391, 6, 1, '1971-07-24'],
        [1391, 6, 30, '1971-08-22'],
        [1391, 12, 1, '1972-01-18'],
        [1391, 12, 29, '1972-02-15'],
        [1398, 1, 1, '1977-12-12'],
        [1398, 1, 29, '1978-01-09'],
        [1398, 6, 1, '1978-05-09'],
        [1398, 6, 29, '1978-06-06'],
        [1398, 12, 1, '1978-11-02'],
        [1398, 12, 29, '1978-11-30'],
        [1405, 1, 1, '1984-09-26'],
        [1405, 1, 30, '1984-10-25'],
        [1405, 6, 1, '1985-02-21'],
        [1405, 6, 30, '1985-03-22'],
        [1405, 12, 1, '1985-08-17'],
        [1405, 12, 30, '1985-09-15'],
        [1412, 1, 1, '1991-07-13'],
        [1412, 1, 30, '1991-08-11'],
        [1412, 6, 1, '1991-12-08'],
        [1412, 6, 29, '1992-01-05'],
        [1412, 12, 1, '1992-06-02'],
        [1412, 12, 30, '1992-07-01'],
        [1419, 1, 1, '1998-04-28'],
        [1419, 1, 29, '1998-05-26'],
        [1419, 6, 1, '1998-09-22'],
        [1419, 6, 30, '1998-10-21'],
        [1419, 12, 1, '1999-03-19'],
        [1419, 12, 29, '1999-04-16'],
        [1426, 1, 1, '2005-02-10'],
        [1426, 1, 29, '2005-03-10'],
        [1426, 6, 1, '2005-07-07'],
        [1426, 6, 30, '2005-08-05'],
        [1426, 12, 1, '2006-01-01'],
        [1426, 12, 30, '2006-01-30'],
        [1433, 1, 1, '2011-11-26'],
        [1433, 1, 30, '2011-12-25'],
        [1433, 6, 1, '2012-04-22'],
        [1433, 6, 30, '2012-05-21'],
        [1433, 12, 1, '2012-10-17'],
        [1433, 12, 29, '2012-11-14'],
        [1440, 1, 1, '2018-09-11'],
        [1440, 1, 29, '2018-10-09'],
        [1440, 6, 1, '2019-02-06'],
        [1440, 6, 30, '2019-03-07'],
        [1440, 12, 1, '2019-08-02'],
        [1440, 12, 29, '2019-08-30'],
        [1447, 1, 1, '2025-06-26'],
        [1447, 1, 30, '2025-07-25'],
        [1447, 6, 1, '2025-11-22'],
        [1447, 6, 29, '2025-12-20'],
        [1447, 12, 1, '2026-05-18'],
        [1447, 12, 29, '2026-06-15'],
        [1454, 1, 1, '2032-04-11'],
        [1454, 1, 30, '2032-05-10'],
        [1454, 6, 1, '2032-09-06'],
        [1454, 6, 30, '2032-10-05'],
        [1454, 12, 1, '2033-03-03'],
        [1454, 12, 29, '2033-03-31'],
        [1461, 1, 1, '2039-01-26'],
        [1461, 1, 29, '2039-02-23'],
        [1461, 6, 1, '2039-06-23'],
        [1461, 6, 29, '2039-07-21'],
        [1461, 12, 1, '2039-12-17'],
        [1461, 12, 29, '2040-01-14'],
        [1468, 1, 1, '2045-11-11'],
        [1468, 1, 29, '2045-12-09'],
        [1468, 6, 1, '2046-04-08'],
        [1468, 6, 29, '2046-05-06'],
        [1468, 12, 1, '2046-10-02'],
        [1468, 12, 29, '2046-10-30'],
        [1475, 1, 1, '2052-08-26'],
        [1475, 1, 29, '2052-09-23'],
        [1475, 6, 1, '2053-01-21'],
        [1475, 6, 30, '2053-02-19'],
        [1475, 12, 1, '2053-07-17'],
        [1475, 12, 29, '2053-08-14'],
        [1482, 1, 1, '2059-06-11'],
        [1482, 1, 30, '2059-07-10'],
        [1482, 6, 1, '2059-11-07'],
        [1482, 6, 30, '2059-12-06'],
        [1482, 12, 1, '2060-05-02'],
        [1482, 12, 29, '2060-05-30'],
        [1489, 1, 1, '2066-03-27'],
        [1489, 1, 30, '2066-04-25'],
        [1489, 6, 1, '2066-08-23'],
        [1489, 6, 29, '2066-09-20'],
        [1489, 12, 1, '2067-02-15'],
        [1489, 12, 30, '2067-03-16'],
        [1496, 1, 1, '2073-01-10'],
        [1496, 1, 29, '2073-02-07'],
        [1496, 6, 1, '2073-06-07'],
        [1496, 6, 30, '2073-07-06'],
        [1496, 12, 1, '2073-11-30'],
        [1496, 12, 30, '2073-12-29'],
        [1448, 1, 1, '2026-06-16'],
        [1447, 2, 1, '2025-07-26'],
        [1448, 2, 1, '2026-07-15'],
        [1447, 3, 1, '2025-08-24'],
        [1448, 3, 1, '2026-08-14'],
        [1447, 4, 1, '2025-09-23'],
        [1448, 4, 1, '2026-09-12'],
        [1447, 5, 1, '2025-10-23'],
        [1448, 5, 1, '2026-10-12'],
        [1448, 6, 1, '2026-11-11'],
        [1447, 7, 1, '2025-12-21'],
        [1448, 7, 1, '2026-12-10'],
        [1447, 8, 1, '2026-01-20'],
        [1448, 8, 1, '2027-01-09'],
        [1447, 9, 1, '2026-02-18'],
        [1448, 9, 1, '2027-02-08'],
        [1447, 10, 1, '2026-03-20'],
        [1448, 10, 1, '2027-03-09'],
        [1447, 11, 1, '2026-04-18'],
        [1448, 11, 1, '2027-04-08'],
        [1448, 12, 1, '2027-05-07'],
        [1447, 12, 9, '2026-05-26'],
        [1447, 12, 10, '2026-05-27'],
        [1448, 3, 12, '2026-08-25'],
        [1448, 12, 10, '2027-05-16'],
        [1427, 6, 1, '2006-06-27'],
        [1364, 8, 1, '1945-07-11'],
        [1356, 6, 15, '1937-08-22'],
        [1499, 12, 29, '2076-11-26'],
        ];
    }

    #[DataProvider('referencePairs')]
    public function test_reference_conversions(int $year, int $month, int $day, string $gregorian): void
    {
        $hijri = HijriDate::parse(sprintf('%04d-%02d-%02d', $year, $month, $day));

        $this->assertSame($gregorian, $hijri->toGregorian()->format('Y-m-d'));
        $this->assertSame($hijri->iso(), HijriDate::fromGregorian($gregorian)->iso());
    }

    public function test_every_supported_day_round_trips(): void
    {
        $checked = 0;

        for ($dayNumber = UmmAlQura::firstDayNumber(); $dayNumber <= UmmAlQura::lastDayNumber(); $dayNumber++) {
            [$year, $month, $day] = UmmAlQura::fromDayNumber($dayNumber);

            $this->assertSame($dayNumber, UmmAlQura::toDayNumber($year, $month, $day));
            $this->assertTrue(UmmAlQura::isValid($year, $month, $day));
            $checked++;
        }

        $this->assertSame(51383, $checked);
    }

    public function test_month_lengths_are_29_or_30_days_and_years_are_354_or_355(): void
    {
        for ($year = UmmAlQura::MIN_YEAR; $year <= UmmAlQura::MAX_YEAR; $year++) {
            $total = 0;

            for ($month = 1; $month <= 12; $month++) {
                $length = UmmAlQura::monthLength($year, $month);

                $this->assertContains($length, [29, 30], sprintf('%d-%02d has %d days.', $year, $month, $length));
                $total += $length;
            }

            $this->assertContains($total, [354, 355], sprintf('Hijri year %d has %d days.', $year, $total));
            $this->assertSame($total, UmmAlQura::daysInYear($year));
        }
    }

    public function test_every_table_entry_is_the_first_day_of_its_month(): void
    {
        $previous = null;

        for ($index = 0; $index < 1740; $index++) {
            $year = intdiv($index, 12) + 1356;
            $month = $index % 12 + 1;
            $start = UmmAlQura::monthStartDayNumber($index);

            $this->assertSame([$year, $month, 1], UmmAlQura::fromDayNumber($start));
            $this->assertSame($index, UmmAlQura::monthIndex($year, $month));

            if ($previous !== null) {
                $gap = $start - $previous;
                $this->assertContains($gap, [29, 30], sprintf('Month %d-%02d starts %d days after the previous month.', $year, $month, $gap));
            }

            $previous = $start;
        }
    }

    /**
     * A fingerprint of the whole 1356-1500 table. If the embedded table ever
     * drifts, this fails before any single date can be quietly wrong.
     */
    public function test_the_embedded_table_matches_the_reference_fingerprint(): void
    {
        $fingerprint = '';

        for ($year = UmmAlQura::MIN_YEAR; $year <= UmmAlQura::MAX_YEAR; $year++) {
            for ($month = 1; $month <= 12; $month++) {
                $fingerprint .= sprintf("%04d-%02d:%d\n", $year, $month, UmmAlQura::monthLength($year, $month));
            }
        }

        $this->assertSame(
            '4a1f0b428341e46c17a9cd268588a6734673ed763c8b16a775f1e8ac0a9260b7',
            hash('sha256', $fingerprint),
        );
    }

    public function test_out_of_range_years_are_rejected(): void
    {
        $this->expectException(OutOfRangeException::class);

        new HijriDate(1355, 12, 29);
    }

    public function test_out_of_range_gregorian_dates_are_rejected(): void
    {
        $this->expectException(OutOfRangeException::class);

        HijriDate::fromGregorian('1937-03-13');
    }

    public function test_dates_that_do_not_exist_in_the_month_are_rejected(): void
    {
        // Ramadan 1447 has 30 days, Shawwal 1447 has 29.
        $this->assertSame(30, UmmAlQura::monthLength(1447, 9));
        $this->assertSame(29, UmmAlQura::monthLength(1447, 10));

        $this->expectException(InvalidHijriDate::class);

        new HijriDate(1447, 10, 30);
    }

    public function test_leap_years_are_the_years_with_355_days(): void
    {
        $this->assertTrue(UmmAlQura::isLeapYear(1447));
        $this->assertTrue(UmmAlQura::isLeapYear(1448));
        $this->assertFalse(UmmAlQura::isLeapYear(1449));
        $this->assertSame(355, UmmAlQura::daysInYear(1447));
        $this->assertSame(355, UmmAlQura::daysInYear(1448));
        $this->assertSame(354, UmmAlQura::daysInYear(1449));
    }

    public function test_day_numbers_outside_the_table_are_rejected(): void
    {
        $this->expectException(OutOfRangeException::class);

        UmmAlQura::fromDayNumber(Gregorian::toDayNumber(1937, 3, 13));
    }
}
