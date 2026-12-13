<?php

declare(strict_types=1);

namespace Elmenofy\HijriEgypt;

use DateTimeImmutable;
use DateTimeInterface;
use DateTimeZone;
use Elmenofy\HijriEgypt\Support\Dates;
use Elmenofy\HijriEgypt\Support\UmmAlQura;

/**
 * The service behind the Hijri facade: Gregorian and Umm al-Qura Hijri dates
 * in both directions, plus formatting with English or Arabic names.
 */
final class HijriConverter
{
    /**
     * @param  array<string, mixed>  $config  The "hijri-egypt" config array.
     */
    public function __construct(private readonly array $config = [])
    {
    }

    /**
     * Gregorian to Hijri.
     */
    public function toHijri(DateTimeInterface|string $date, DateTimeZone|string|null $timezone = null): HijriDate
    {
        return HijriDate::fromGregorian($date, $this->resolveTimezone($timezone));
    }

    /**
     * Hijri to Gregorian. Accepts a HijriDate, "1447-09-01", or [1447, 9, 1].
     *
     * @param  array{0: int, 1: int, 2: int}|array{year: int, month: int, day: int}|string  $date
     */
    public function toGregorian(
        HijriDate|array|string $date,
        DateTimeZone|string|null $timezone = null,
    ): DateTimeImmutable {
        $hijri = $date instanceof HijriDate ? $date : HijriDate::parse($date);

        return $hijri->toGregorian($this->resolveTimezone($timezone));
    }

    public function now(DateTimeZone|string|null $timezone = null): HijriDate
    {
        return HijriDate::now($this->resolveTimezone($timezone));
    }

    public function today(DateTimeZone|string|null $timezone = null): HijriDate
    {
        return $this->now($timezone);
    }

    /**
     * Today's Hijri date written with the configured (or given) format.
     */
    public function todayFormatted(?string $format = null, ?string $lang = null): string
    {
        return $this->now()->format(
            $format ?? $this->defaultFormat(),
            $lang ?? $this->defaultLanguage(),
        );
    }

    /**
     * Hijri string of a Gregorian date, using the configured defaults.
     */
    public function format(
        DateTimeInterface|string $date,
        ?string $format = null,
        ?string $lang = null,
    ): string {
        return $this->toHijri($date)->format(
            $format ?? $this->defaultFormat(),
            $lang ?? $this->defaultLanguage(),
        );
    }

    public function monthLength(int $year, int $month): int
    {
        return UmmAlQura::monthLength($year, $month);
    }

    public function isLeapYear(int $year): bool
    {
        return UmmAlQura::isLeapYear($year);
    }

    public function isValid(int $year, int $month, int $day): bool
    {
        return UmmAlQura::isValid($year, $month, $day);
    }

    /**
     * @return array{from: int, to: int} Supported Hijri years.
     */
    public function hijriRange(): array
    {
        return ['from' => UmmAlQura::MIN_YEAR, 'to' => UmmAlQura::MAX_YEAR];
    }

    /**
     * @return array{from: string, to: string} Supported Gregorian dates.
     */
    public function gregorianRange(): array
    {
        return UmmAlQura::gregorianRange();
    }

    public function defaultFormat(): string
    {
        $format = $this->config['format'] ?? null;

        return is_string($format) && $format !== '' ? $format : 'j F Y';
    }

    public function defaultLanguage(): string
    {
        $locale = $this->config['locale'] ?? null;

        return is_string($locale) && $locale !== '' ? $locale : 'en';
    }

    public function resolveTimezone(DateTimeZone|string|null $timezone = null): DateTimeZone
    {
        return Dates::toTimeZone($timezone ?? ($this->config['timezone'] ?? null));
    }
}
