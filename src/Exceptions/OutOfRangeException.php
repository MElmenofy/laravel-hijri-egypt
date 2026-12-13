<?php

declare(strict_types=1);

namespace Elmenofy\HijriEgypt\Exceptions;

use Elmenofy\HijriEgypt\Support\UmmAlQura;
use OutOfRangeException as BaseOutOfRangeException;

/**
 * Thrown when a date falls outside the supported Umm al-Qura range
 * (1356-01-01 AH to 1500-12-30 AH, which is 1937-03-14 to 2077-11-16).
 */
class OutOfRangeException extends BaseOutOfRangeException
{
    public static function hijriYear(int $year): self
    {
        return new self(sprintf(
            'The Hijri year %d is outside the supported Umm al-Qura range (%d-%d AH).',
            $year,
            UmmAlQura::MIN_YEAR,
            UmmAlQura::MAX_YEAR,
        ));
    }

    public static function gregorianDate(string $date): self
    {
        return new self(sprintf(
            'The date %s is outside the supported Umm al-Qura range (1937-03-14 to 2077-11-16).',
            $date,
        ));
    }
}
