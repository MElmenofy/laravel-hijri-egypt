<?php

declare(strict_types=1);

namespace Elmenofy\HijriEgypt\Tests\Unit;

use Elmenofy\HijriEgypt\Support\Gregorian;
use Elmenofy\HijriEgypt\Tests\TestCase;

class GregorianTest extends TestCase
{
    public function test_the_unix_epoch_is_day_zero(): void
    {
        $this->assertSame(0, Gregorian::toDayNumber(1970, 1, 1));
        $this->assertSame([1970, 1, 1], Gregorian::fromDayNumber(0));
    }

    public function test_known_anchors(): void
    {
        $this->assertSame([1924, 8, 1], Gregorian::fromDayNumber(-16589));
        $this->assertSame([2077, 11, 16], Gregorian::fromDayNumber(39401));
        $this->assertSame(-1, Gregorian::toDayNumber(1969, 12, 31));
        $this->assertSame([2000, 2, 29], Gregorian::fromDayNumber(Gregorian::toDayNumber(2000, 2, 29)));
    }

    public function test_every_day_round_trips_across_four_centuries(): void
    {
        for ($dayNumber = -40000; $dayNumber <= 40000; $dayNumber++) {
            [$year, $month, $day] = Gregorian::fromDayNumber($dayNumber);

            $this->assertSame(
                $dayNumber,
                Gregorian::toDayNumber($year, $month, $day),
                sprintf('Failed to round-trip day number %d (%04d-%02d-%02d).', $dayNumber, $year, $month, $day),
            );
        }
    }

    public function test_leap_years(): void
    {
        $this->assertTrue(Gregorian::isLeapYear(2000));
        $this->assertTrue(Gregorian::isLeapYear(2024));
        $this->assertFalse(Gregorian::isLeapYear(1900));
        $this->assertFalse(Gregorian::isLeapYear(2026));
        $this->assertSame(29, Gregorian::daysInMonth(2024, 2));
        $this->assertSame(28, Gregorian::daysInMonth(2026, 2));
        $this->assertSame(31, Gregorian::daysInMonth(2026, 12));
        $this->assertSame(30, Gregorian::daysInMonth(2026, 4));
    }

    public function test_day_of_week(): void
    {
        // 1970-01-01 was a Thursday.
        $this->assertSame(4, Gregorian::dayOfWeek(0));
        // 2026-12-13 is a Sunday.
        $this->assertSame(0, Gregorian::dayOfWeek(Gregorian::toDayNumber(2026, 12, 13)));
        // 2026-02-18 is a Wednesday.
        $this->assertSame(3, Gregorian::dayOfWeek(Gregorian::toDayNumber(2026, 2, 18)));
    }

    public function test_date_validation(): void
    {
        $this->assertTrue(Gregorian::isValidDate(2024, 2, 29));
        $this->assertFalse(Gregorian::isValidDate(2026, 2, 29));
        $this->assertFalse(Gregorian::isValidDate(2026, 13, 1));
        $this->assertFalse(Gregorian::isValidDate(2026, 0, 1));
    }
}
