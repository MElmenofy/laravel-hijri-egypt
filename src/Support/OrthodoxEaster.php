<?php

declare(strict_types=1);

namespace Elmenofy\HijriEgypt\Support;

use InvalidArgumentException;

/**
 * Date of Orthodox (Coptic) Easter Sunday in the Gregorian calendar.
 *
 * Egypt's spring holiday Sham El Nessim is the Monday that follows it, so the
 * package needs the Orthodox date rather than the Western one. The calculation
 * is the Meeus/Butcher Julian algorithm; the resulting Julian date is shifted
 * by the 13-day Julian-to-Gregorian offset that holds from 1900-03-01 to
 * 2100-02-28, which covers every year this class accepts.
 */
final class OrthodoxEaster
{
    public const MIN_YEAR = 1900;

    public const MAX_YEAR = 2099;

    private const JULIAN_TO_GREGORIAN_OFFSET = 13;

    /**
     * @return array{0: int, 1: int, 2: int} Gregorian [year, month, day]
     */
    public static function gregorianDate(int $year): array
    {
        if ($year < self::MIN_YEAR || $year > self::MAX_YEAR) {
            throw new InvalidArgumentException(sprintf(
                'Orthodox Easter can only be computed for years %d to %d, %d given.',
                self::MIN_YEAR,
                self::MAX_YEAR,
                $year,
            ));
        }

        $a = $year % 4;
        $b = $year % 7;
        $c = $year % 19;
        $d = (19 * $c + 15) % 30;
        $e = (2 * $a + 4 * $b - $d + 34) % 7;
        $month = intdiv($d + $e + 114, 31);
        $day = (($d + $e + 114) % 31) + 1;

        return Gregorian::fromDayNumber(
            Gregorian::toDayNumber($year, $month, $day) + self::JULIAN_TO_GREGORIAN_OFFSET,
        );
    }

    /**
     * Sham El Nessim: the Monday after Orthodox Easter.
     *
     * @return array{0: int, 1: int, 2: int}
     */
    public static function shamElNessim(int $year): array
    {
        [$y, $m, $d] = self::gregorianDate($year);

        return Gregorian::fromDayNumber(Gregorian::toDayNumber($y, $m, $d) + 1);
    }
}
