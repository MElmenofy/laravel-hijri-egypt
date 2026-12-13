<?php

declare(strict_types=1);

namespace Elmenofy\HijriEgypt;

use DateTimeImmutable;
use DateTimeInterface;
use DateTimeZone;
use Elmenofy\HijriEgypt\Exceptions\OutOfRangeException;
use Elmenofy\HijriEgypt\Support\Dates;
use Elmenofy\HijriEgypt\Support\OrthodoxEaster;
use Elmenofy\HijriEgypt\Support\UmmAlQura;
use InvalidArgumentException;

/**
 * Egyptian public holidays.
 *
 * The calculator returns the statutory dates: anniversaries that fall on the
 * same Gregorian day every year, the Umm al-Qura dates of the Islamic
 * holidays, and Sham El Nessim. The Egyptian cabinet moves many midweek
 * holidays to the nearest Thursday and stretches the two Eids across the
 * weekend, and religious dates follow the local moon sighting, so the days
 * that are actually observed can differ by a day or two. Pin the observed
 * days in the "overrides" config key when you need them.
 */
final class EgyptianHolidays
{
    /**
     * @var array<string, array{0: int, 1: int, 2: string, 3: string}> key => [month, day, English name, Arabic name]
     */
    private const FIXED = [
        'coptic_christmas' => [1, 7, 'Coptic Christmas Day', 'عيد الميلاد المجيد'],
        'police_day' => [1, 25, 'January 25 Revolution and National Police Day', 'ثورة 25 يناير وعيد الشرطة'],
        'sinai_liberation_day' => [4, 25, 'Sinai Liberation Day', 'عيد تحرير سيناء'],
        'labour_day' => [5, 1, 'Labour Day', 'عيد العمال'],
        'june_30_revolution' => [6, 30, 'June 30 Revolution', 'ثورة 30 يونيو'],
        'july_23_revolution' => [7, 23, 'July 23 Revolution Day', 'ثورة 23 يوليو'],
        'armed_forces_day' => [10, 6, 'Armed Forces Day', 'عيد القوات المسلحة'],
    ];

    /**
     * @var array<string, array{0: int, 1: list<int>, 2: string, 3: string}> key => [Hijri month, Hijri days, English name, Arabic name]
     */
    private const HIJRI = [
        'islamic_new_year' => [1, [1], 'Islamic New Year', 'رأس السنة الهجرية'],
        'prophets_birthday' => [3, [12], "Prophet Muhammad's Birthday", 'المولد النبوي الشريف'],
        'eid_al_fitr' => [10, [1, 2, 3], 'Eid al-Fitr', 'عيد الفطر المبارك'],
        'arafat_day' => [12, [9], 'Arafat Day', 'يوم عرفة'],
        'eid_al_adha' => [12, [10, 11, 12, 13], 'Eid al-Adha', 'عيد الأضحى المبارك'],
    ];

    private const SHAM_EL_NESSIM = 'sham_el_nessim';

    /**
     * @param  array<string, mixed>  $config  The "hijri-egypt" config array.
     */
    public function __construct(
        private readonly HijriConverter $converter,
        private readonly array $config = [],
    ) {
    }

    /**
     * Every holiday in a Gregorian year, sorted by date.
     *
     * @return list<Holiday>
     */
    public function forYear(int $year, DateTimeZone|string|null $timezone = null): array
    {
        $timezone = $this->converter->resolveTimezone($timezone);
        $holidays = [];

        foreach (self::FIXED as $key => [$month, $day, $name, $nameAr]) {
            if (! $this->enabled($key)) {
                continue;
            }

            $holidays[] = new Holiday(
                $key,
                $name,
                $nameAr,
                $this->date($year, $month, $day, $timezone),
                Holiday::TYPE_FIXED,
            );
        }

        if ($this->enabled(self::SHAM_EL_NESSIM)) {
            try {
                [$y, $m, $d] = OrthodoxEaster::shamElNessim($year);

                $holidays[] = new Holiday(
                    self::SHAM_EL_NESSIM,
                    'Sham El Nessim (Spring Festival)',
                    'شم النسيم',
                    $this->date($y, $m, $d, $timezone),
                    Holiday::TYPE_COPTIC,
                );
            } catch (InvalidArgumentException) {
                // Outside the years the Orthodox Easter cycle is valid for.
            }
        }

        foreach ($this->hijriHolidays($year, $timezone) as $holiday) {
            $holidays[] = $holiday;
        }

        $holidays = $this->applyOverrides($holidays, $year, $timezone);

        usort($holidays, static function (Holiday $a, Holiday $b): int {
            return [$a->iso(), $a->key] <=> [$b->iso(), $b->key];
        });

        return $holidays;
    }

    /**
     * Holidays between two dates, inclusive, sorted by date.
     *
     * @return list<Holiday>
     */
    public function between(
        DateTimeInterface|string $from,
        DateTimeInterface|string $to,
        DateTimeZone|string|null $timezone = null,
    ): array {
        $timezone = $this->converter->resolveTimezone($timezone);
        $start = Dates::startOfDay($from, $timezone);
        $end = Dates::startOfDay($to, $timezone);

        if ($end < $start) {
            return [];
        }

        $holidays = [];

        for ($year = (int) $start->format('Y'); $year <= (int) $end->format('Y'); $year++) {
            foreach ($this->forYear($year, $timezone) as $holiday) {
                if ($holiday->date >= $start && $holiday->date <= $end) {
                    $holidays[] = $holiday;
                }
            }
        }

        usort($holidays, static function (Holiday $a, Holiday $b): int {
            return [$a->iso(), $a->key] <=> [$b->iso(), $b->key];
        });

        return $holidays;
    }

    /**
     * Holidays that fall on a given day.
     *
     * @return list<Holiday>
     */
    public function on(DateTimeInterface|string $date, DateTimeZone|string|null $timezone = null): array
    {
        $timezone = $this->converter->resolveTimezone($timezone);
        $day = Dates::startOfDay($date, $timezone);
        $year = (int) $day->format('Y');

        return array_values(array_filter(
            $this->forYear($year, $timezone),
            static fn (Holiday $holiday): bool => $holiday->iso() === $day->format('Y-m-d'),
        ));
    }

    public function isHoliday(DateTimeInterface|string $date, DateTimeZone|string|null $timezone = null): bool
    {
        return $this->on($date, $timezone) !== [];
    }

    /**
     * Holiday names for a day, joined with ", ", in the given language.
     */
    public function nameFor(
        DateTimeInterface|string $date,
        ?string $lang = null,
        DateTimeZone|string|null $timezone = null,
    ): string {
        $lang ??= $this->converter->defaultLanguage();

        return implode(', ', array_map(
            static fn (Holiday $holiday): string => $holiday->name($lang),
            $this->on($date, $timezone),
        ));
    }

    /**
     * The next holiday on or after a date.
     */
    public function next(DateTimeInterface|string $date, DateTimeZone|string|null $timezone = null): ?Holiday
    {
        $timezone = $this->converter->resolveTimezone($timezone);
        $start = Dates::startOfDay($date, $timezone);

        foreach ($this->between($start, $start->modify('+400 days'), $timezone) as $holiday) {
            if ($holiday->date >= $start) {
                return $holiday;
            }
        }

        return null;
    }

    /**
     * The holiday keys this calculator knows about.
     *
     * @return list<string>
     */
    public function keys(): array
    {
        return array_merge(array_keys(self::FIXED), array_keys(self::HIJRI), [self::SHAM_EL_NESSIM]);
    }

    public function enabled(string $key): bool
    {
        $holidays = $this->config['holidays'] ?? [];

        if (! is_array($holidays) || ! array_key_exists($key, $holidays)) {
            return true;
        }

        return (bool) $holidays[$key];
    }

    /**
     * @return list<Holiday>
     */
    private function hijriHolidays(int $year, DateTimeZone $timezone): array
    {
        $range = UmmAlQura::gregorianRange();

        if ($year < (int) substr($range['from'], 0, 4) || $year > (int) substr($range['to'], 0, 4)) {
            return [];
        }

        try {
            $first = HijriDate::fromGregorian($this->date($year, 1, 1, $timezone));
        } catch (OutOfRangeException) {
            // The table starts partway through the first supported year.
            $first = new HijriDate(UmmAlQura::MIN_YEAR, 1, 1);
        }

        try {
            $last = HijriDate::fromGregorian($this->date($year, 12, 31, $timezone));
        } catch (OutOfRangeException) {
            // And it ends partway through the last one.
            $last = new HijriDate(UmmAlQura::MAX_YEAR, 12, 1);
        }

        $holidays = [];

        foreach (self::HIJRI as $key => [$month, $days, $name, $nameAr]) {
            if (! $this->enabled($key)) {
                continue;
            }

            for ($hijriYear = $first->year; $hijriYear <= $last->year; $hijriYear++) {
                if (! UmmAlQura::supportsYear($hijriYear)) {
                    continue;
                }

                foreach ($days as $day) {
                    if (! UmmAlQura::isValid($hijriYear, $month, $day)) {
                        continue;
                    }

                    $hijri = new HijriDate($hijriYear, $month, $day);
                    $gregorian = $hijri->toGregorian($timezone);

                    if ((int) $gregorian->format('Y') !== $year) {
                        continue;
                    }

                    $holidays[] = new Holiday(
                        $key,
                        $name,
                        $nameAr,
                        $gregorian,
                        Holiday::TYPE_HIJRI,
                        $hijri->iso(),
                    );
                }
            }
        }

        return $holidays;
    }

    /**
     * @param  list<Holiday>  $holidays
     * @return list<Holiday>
     */
    private function applyOverrides(array $holidays, int $year, DateTimeZone $timezone): array
    {
        $overrides = $this->config['overrides'] ?? [];

        if (! is_array($overrides)) {
            return $holidays;
        }

        foreach ($overrides as $spec => $dates) {
            $parts = explode(':', (string) $spec, 2);

            if (count($parts) !== 2 || (int) $parts[1] !== $year) {
                continue;
            }

            $key = $parts[0];

            if (! $this->enabled($key)) {
                continue;
            }

            [$name, $nameAr, $type] = $this->describe($key, $holidays);

            $holidays = array_values(array_filter(
                $holidays,
                static fn (Holiday $holiday): bool => $holiday->key !== $key,
            ));

            foreach ((array) $dates as $date) {
                $holidays[] = new Holiday(
                    $key,
                    $name,
                    $nameAr,
                    Dates::startOfDay($date, $timezone),
                    $type,
                );
            }
        }

        return $holidays;
    }

    /**
     * @param  list<Holiday>  $holidays
     * @return array{0: string, 1: string, 2: string} name, Arabic name, type
     */
    private function describe(string $key, array $holidays): array
    {
        foreach ($holidays as $holiday) {
            if ($holiday->key === $key) {
                return [$holiday->name, $holiday->nameAr, $holiday->type];
            }
        }

        if (isset(self::FIXED[$key])) {
            return [self::FIXED[$key][2], self::FIXED[$key][3], Holiday::TYPE_FIXED];
        }

        if (isset(self::HIJRI[$key])) {
            return [self::HIJRI[$key][2], self::HIJRI[$key][3], Holiday::TYPE_HIJRI];
        }

        if ($key === self::SHAM_EL_NESSIM) {
            return ['Sham El Nessim (Spring Festival)', 'شم النسيم', Holiday::TYPE_COPTIC];
        }

        return [$key, $key, Holiday::TYPE_FIXED];
    }

    private function date(int $year, int $month, int $day, DateTimeZone $timezone): DateTimeImmutable
    {
        return new DateTimeImmutable(sprintf('%04d-%02d-%02d 00:00:00', $year, $month, $day), $timezone);
    }
}
