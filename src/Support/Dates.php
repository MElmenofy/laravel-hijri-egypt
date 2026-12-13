<?php

declare(strict_types=1);

namespace Elmenofy\HijriEgypt\Support;

use DateTimeImmutable;
use DateTimeInterface;
use DateTimeZone;
use Exception;
use InvalidArgumentException;

/**
 * Turns the shapes a caller may pass (a string, a DateTimeInterface, a Carbon
 * instance) into one DateTimeImmutable in the timezone the package works in.
 */
final class Dates
{
    private const INPUT_FORMATS = ['!Y-m-d', '!Y/m/d', '!Y-m-d H:i', '!Y-m-d H:i:s'];

    public static function toDateTimeImmutable(
        DateTimeInterface|string $date,
        DateTimeZone|string|null $timezone = null,
    ): DateTimeImmutable {
        $timezone = self::toTimeZone($timezone);

        if ($date instanceof DateTimeInterface) {
            return DateTimeImmutable::createFromInterface($date)->setTimezone($timezone);
        }

        $value = trim($date);

        if ($value === '') {
            throw new InvalidArgumentException('An empty string is not a date.');
        }

        foreach (self::INPUT_FORMATS as $format) {
            $parsed = DateTimeImmutable::createFromFormat($format, $value, $timezone);

            if ($parsed !== false && $parsed->format(substr($format, 1)) === $value) {
                return $parsed;
            }
        }

        try {
            return new DateTimeImmutable($value, $timezone);
        } catch (Exception) {
            throw new InvalidArgumentException(sprintf('The value "%s" could not be read as a date.', $value));
        }
    }

    public static function toTimeZone(DateTimeZone|string|null $timezone = null): DateTimeZone
    {
        if ($timezone instanceof DateTimeZone) {
            return $timezone;
        }

        if (is_string($timezone) && $timezone !== '') {
            return new DateTimeZone($timezone);
        }

        return new DateTimeZone(date_default_timezone_get());
    }

    /**
     * Midnight of a date in the given timezone.
     */
    public static function startOfDay(
        DateTimeInterface|string $date,
        DateTimeZone|string|null $timezone = null,
    ): DateTimeImmutable {
        return self::toDateTimeImmutable($date, $timezone)->setTime(0, 0);
    }
}
