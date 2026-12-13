<?php

declare(strict_types=1);

namespace Elmenofy\HijriEgypt\Facades;

use Elmenofy\HijriEgypt\HijriConverter;
use Illuminate\Support\Facades\Facade;

/**
 * @method static \Elmenofy\HijriEgypt\HijriDate toHijri(\DateTimeInterface|string $date, \DateTimeZone|string|null $timezone = null)
 * @method static \DateTimeImmutable toGregorian(\Elmenofy\HijriEgypt\HijriDate|array|string $date, \DateTimeZone|string|null $timezone = null)
 * @method static \Elmenofy\HijriEgypt\HijriDate now(\DateTimeZone|string|null $timezone = null)
 * @method static \Elmenofy\HijriEgypt\HijriDate today(\DateTimeZone|string|null $timezone = null)
 * @method static string todayFormatted(?string $format = null, ?string $lang = null)
 * @method static string format(\DateTimeInterface|string $date, ?string $format = null, ?string $lang = null)
 * @method static int monthLength(int $year, int $month)
 * @method static bool isLeapYear(int $year)
 * @method static bool isValid(int $year, int $month, int $day)
 * @method static array{from: int, to: int} hijriRange()
 * @method static array{from: string, to: string} gregorianRange()
 *
 * @see \Elmenofy\HijriEgypt\HijriConverter
 */
class Hijri extends Facade
{
    protected static function getFacadeAccessor(): string
    {
        return HijriConverter::class;
    }
}
