<?php

declare(strict_types=1);

namespace Elmenofy\HijriEgypt\Support;

/**
 * Proleptic Gregorian calendar arithmetic on plain day numbers.
 *
 * A day number counts the days elapsed since 1970-01-01, which is day 0.
 * The routines are Howard Hinnant's "days from civil" and "civil from days"
 * algorithms, so the package needs neither ext-calendar nor ext-intl and does
 * not depend on the platform timezone database.
 */
final class Gregorian
{
    private const UNIX_EPOCH_ORDINAL = 719468;

    /**
     * Day number of a Gregorian date.
     */
    public static function toDayNumber(int $year, int $month, int $day): int
    {
        $y = $month <= 2 ? $year - 1 : $year;
        $era = intdiv($y >= 0 ? $y : $y - 399, 400);
        $yearOfEra = $y - $era * 400;
        $dayOfYear = intdiv(153 * ($month + ($month > 2 ? -3 : 9)) + 2, 5) + $day - 1;
        $dayOfEra = $yearOfEra * 365 + intdiv($yearOfEra, 4) - intdiv($yearOfEra, 100) + $dayOfYear;

        return $era * 146097 + $dayOfEra - self::UNIX_EPOCH_ORDINAL;
    }

    /**
     * Gregorian date of a day number, as [year, month, day].
     *
     * @return array{0: int, 1: int, 2: int}
     */
    public static function fromDayNumber(int $dayNumber): array
    {
        $z = $dayNumber + self::UNIX_EPOCH_ORDINAL;
        $era = intdiv($z >= 0 ? $z : $z - 146096, 146097);
        $dayOfEra = $z - $era * 146097;
        $yearOfEra = intdiv(
            $dayOfEra - intdiv($dayOfEra, 1460) + intdiv($dayOfEra, 36524) - intdiv($dayOfEra, 146096),
            365,
        );
        $year = $yearOfEra + $era * 400;
        $dayOfYear = $dayOfEra - (365 * $yearOfEra + intdiv($yearOfEra, 4) - intdiv($yearOfEra, 100));
        $monthPrime = intdiv(5 * $dayOfYear + 2, 153);
        $day = $dayOfYear - intdiv(153 * $monthPrime + 2, 5) + 1;
        $month = $monthPrime + ($monthPrime < 10 ? 3 : -9);

        return [$month <= 2 ? $year + 1 : $year, $month, $day];
    }

    public static function isLeapYear(int $year): bool
    {
        return ($year % 4 === 0 && $year % 100 !== 0) || $year % 400 === 0;
    }

    public static function daysInMonth(int $year, int $month): int
    {
        if ($month === 2) {
            return self::isLeapYear($year) ? 29 : 28;
        }

        return in_array($month, [4, 6, 9, 11], true) ? 30 : 31;
    }

    public static function isValidDate(int $year, int $month, int $day): bool
    {
        return $year >= 1
            && $month >= 1
            && $month <= 12
            && $day >= 1
            && $day <= self::daysInMonth($year, $month);
    }

    /**
     * Day of the week for a day number: 0 is Sunday, 6 is Saturday.
     */
    public static function dayOfWeek(int $dayNumber): int
    {
        return (($dayNumber + 4) % 7 + 7) % 7;
    }
}
