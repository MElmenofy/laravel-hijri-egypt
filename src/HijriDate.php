<?php

declare(strict_types=1);

namespace Elmenofy\HijriEgypt;

use DateTimeImmutable;
use DateTimeInterface;
use DateTimeZone;
use Elmenofy\HijriEgypt\Exceptions\InvalidHijriDate;
use Elmenofy\HijriEgypt\Exceptions\OutOfRangeException;
use Elmenofy\HijriEgypt\Support\Dates;
use Elmenofy\HijriEgypt\Support\Gregorian;
use Elmenofy\HijriEgypt\Support\UmmAlQura;
use JsonSerializable;
use Stringable;

/**
 * An immutable Hijri date in the Umm al-Qura calendar.
 *
 * Supported range: 1343-01-01 AH to 1500-12-30 AH (1924-08-01 to 2077-11-16).
 */
final class HijriDate implements JsonSerializable, Stringable
{
    public const MIN_YEAR = UmmAlQura::MIN_YEAR;

    public const MAX_YEAR = UmmAlQura::MAX_YEAR;

    public const MONTHS_EN = [
        1 => 'Muharram',
        2 => 'Safar',
        3 => "Rabi' al-Awwal",
        4 => "Rabi' al-Thani",
        5 => 'Jumada al-Ula',
        6 => 'Jumada al-Akhirah',
        7 => 'Rajab',
        8 => "Sha'ban",
        9 => 'Ramadan',
        10 => 'Shawwal',
        11 => "Dhu al-Qi'dah",
        12 => 'Dhu al-Hijjah',
    ];

    public const MONTHS_EN_SHORT = [
        1 => 'Muh',
        2 => 'Saf',
        3 => 'Rab I',
        4 => 'Rab II',
        5 => 'Jum I',
        6 => 'Jum II',
        7 => 'Raj',
        8 => 'Sha',
        9 => 'Ram',
        10 => 'Shaw',
        11 => 'Dhu Q',
        12 => 'Dhu H',
    ];

    public const MONTHS_AR = [
        1 => 'محرم',
        2 => 'صفر',
        3 => 'ربيع الأول',
        4 => 'ربيع الآخر',
        5 => 'جمادى الأولى',
        6 => 'جمادى الآخرة',
        7 => 'رجب',
        8 => 'شعبان',
        9 => 'رمضان',
        10 => 'شوال',
        11 => 'ذو القعدة',
        12 => 'ذو الحجة',
    ];

    public const DAYS_EN = ['Sunday', 'Monday', 'Tuesday', 'Wednesday', 'Thursday', 'Friday', 'Saturday'];

    public const DAYS_EN_SHORT = ['Sun', 'Mon', 'Tue', 'Wed', 'Thu', 'Fri', 'Sat'];

    public const DAYS_AR = ['الأحد', 'الاثنين', 'الثلاثاء', 'الأربعاء', 'الخميس', 'الجمعة', 'السبت'];

    public readonly int $year;

    public readonly int $month;

    public readonly int $day;

    /**
     * @throws OutOfRangeException when the year is outside the Umm al-Qura table
     * @throws InvalidHijriDate when the date does not exist in that month
     */
    public function __construct(int $year, int $month, int $day)
    {
        if (! UmmAlQura::supportsYear($year)) {
            throw OutOfRangeException::hijriYear($year);
        }

        if (! UmmAlQura::isValid($year, $month, $day)) {
            throw InvalidHijriDate::because($year, $month, $day, sprintf(
                'the month %d has %d days',
                $month,
                ($month >= 1 && $month <= 12) ? UmmAlQura::monthLength($year, $month) : 0,
            ));
        }

        $this->year = $year;
        $this->month = $month;
        $this->day = $day;
    }

    /**
     * Hijri date of a Gregorian date. A string is read in the given timezone.
     */
    public static function fromGregorian(
        DateTimeInterface|string $date,
        DateTimeZone|string|null $timezone = null,
    ): self {
        $moment = Dates::toDateTimeImmutable($date, $timezone);
        [$year, $month, $day] = UmmAlQura::fromDayNumber(
            Gregorian::toDayNumber(
                (int) $moment->format('Y'),
                (int) $moment->format('n'),
                (int) $moment->format('j'),
            ),
        );

        return new self($year, $month, $day);
    }

    /**
     * Read a Hijri date written as 1447-09-01, 1447/9/1 or [1447, 9, 1].
     *
     * @param  array{0: int, 1: int, 2: int}|array{year: int, month: int, day: int}|string  $value
     */
    public static function parse(array|string $value): self
    {
        if (is_array($value)) {
            $date = array_is_list($value)
                ? array_combine(['year', 'month', 'day'], array_pad($value, 3, null))
                : $value;

            return new self((int) ($date['year'] ?? 0), (int) ($date['month'] ?? 0), (int) ($date['day'] ?? 0));
        }

        if (preg_match('/^\s*(\d{4})\s*[-\/]\s*(\d{1,2})\s*[-\/]\s*(\d{1,2})\s*$/', $value, $matches) !== 1) {
            throw InvalidHijriDate::unparsable($value);
        }

        return new self((int) $matches[1], (int) $matches[2], (int) $matches[3]);
    }

    public static function now(DateTimeZone|string|null $timezone = null): self
    {
        return self::fromGregorian('now', $timezone);
    }

    /**
     * The Gregorian day this Hijri date falls on, at midnight.
     */
    public function toGregorian(DateTimeZone|string|null $timezone = null): DateTimeImmutable
    {
        $date = Dates::toTimeZone($timezone);

        return (new DateTimeImmutable('@'.($this->toDayNumber() * 86400)))->setTimezone($date);
    }

    /**
     * Format the Hijri date. Tokens: Y y m n d j F M l D.
     *
     * Everything else is copied through, so "j F Y" gives "12 Ramadan 1447"
     * and "l، j F Y" gives the Arabic weekday followed by the Arabic date.
     */
    public function format(string $format = 'j F Y', string $lang = 'en'): string
    {
        return strtr($format, [
            'Y' => sprintf('%04d', $this->year),
            'y' => substr(sprintf('%04d', $this->year), -2),
            'm' => sprintf('%02d', $this->month),
            'n' => (string) $this->month,
            'd' => sprintf('%02d', $this->day),
            'j' => (string) $this->day,
            'F' => $this->monthName($lang),
            'M' => $this->shortMonthName($lang),
            'l' => $this->dayName($lang),
            'D' => $this->shortDayName($lang),
        ]);
    }

    public function monthName(string $lang = 'en'): string
    {
        return $this->isArabic($lang) ? self::MONTHS_AR[$this->month] : self::MONTHS_EN[$this->month];
    }

    public function shortMonthName(string $lang = 'en'): string
    {
        return $this->isArabic($lang) ? self::MONTHS_AR[$this->month] : self::MONTHS_EN_SHORT[$this->month];
    }

    public function dayName(string $lang = 'en'): string
    {
        $day = $this->dayOfWeek();

        return $this->isArabic($lang) ? self::DAYS_AR[$day] : self::DAYS_EN[$day];
    }

    public function shortDayName(string $lang = 'en'): string
    {
        return $this->isArabic($lang) ? self::DAYS_AR[$this->dayOfWeek()] : self::DAYS_EN_SHORT[$this->dayOfWeek()];
    }

    /**
     * 0 is Sunday, 6 is Saturday.
     */
    public function dayOfWeek(): int
    {
        return Gregorian::dayOfWeek($this->toDayNumber());
    }

    public function dayOfYear(): int
    {
        return $this->toDayNumber() - UmmAlQura::monthStartDayNumber(UmmAlQura::monthIndex($this->year, 1)) + 1;
    }

    public function monthLength(): int
    {
        return UmmAlQura::monthLength($this->year, $this->month);
    }

    public function isLeapYear(): bool
    {
        return UmmAlQura::isLeapYear($this->year);
    }

    public function addDays(int $days): self
    {
        [$year, $month, $day] = UmmAlQura::fromDayNumber($this->toDayNumber() + $days);

        return new self($year, $month, $day);
    }

    public function subDays(int $days): self
    {
        return $this->addDays(-$days);
    }

    /**
     * Days from this date to $other: positive when $other is later.
     */
    public function diffInDays(self $other): int
    {
        return $other->toDayNumber() - $this->toDayNumber();
    }

    public function equals(self $other): bool
    {
        return $this->year === $other->year
            && $this->month === $other->month
            && $this->day === $other->day;
    }

    public function isBefore(self $other): bool
    {
        return $this->toDayNumber() < $other->toDayNumber();
    }

    public function isAfter(self $other): bool
    {
        return $this->toDayNumber() > $other->toDayNumber();
    }

    public function toDayNumber(): int
    {
        return UmmAlQura::toDayNumber($this->year, $this->month, $this->day);
    }

    public function iso(): string
    {
        return sprintf('%04d-%02d-%02d', $this->year, $this->month, $this->day);
    }

    /**
     * @return array{year: int, month: int, day: int, iso: string, month_name: string, month_name_ar: string}
     */
    public function toArray(): array
    {
        return [
            'year' => $this->year,
            'month' => $this->month,
            'day' => $this->day,
            'iso' => $this->iso(),
            'month_name' => $this->monthName('en'),
            'month_name_ar' => $this->monthName('ar'),
        ];
    }

    /**
     * @return array{year: int, month: int, day: int, iso: string, month_name: string, month_name_ar: string}
     */
    public function jsonSerialize(): array
    {
        return $this->toArray();
    }

    public function __toString(): string
    {
        return $this->iso();
    }

    private function isArabic(string $lang): bool
    {
        return str_starts_with(strtolower($lang), 'ar');
    }
}
