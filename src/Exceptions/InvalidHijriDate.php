<?php

declare(strict_types=1);

namespace Elmenofy\HijriEgypt\Exceptions;

use InvalidArgumentException;

/**
 * Thrown when a Hijri date does not exist in the Umm al-Qura calendar,
 * for example 30 Ramadan 1447 when that month has 29 days.
 */
class InvalidHijriDate extends InvalidArgumentException
{
    public static function because(int $year, int $month, int $day, string $reason): self
    {
        return new self(sprintf(
            'The Hijri date %04d-%02d-%02d is invalid: %s',
            $year,
            $month,
            $day,
            $reason,
        ));
    }

    public static function unparsable(string $value): self
    {
        return new self(sprintf(
            'The value "%s" is not a Hijri date. Use the YYYY-MM-DD format, for example 1447-09-01.',
            $value,
        ));
    }
}
