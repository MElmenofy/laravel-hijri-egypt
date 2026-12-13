<?php

declare(strict_types=1);

namespace Elmenofy\HijriEgypt\Tests\Unit;

use Elmenofy\HijriEgypt\EgyptianHolidays;
use Elmenofy\HijriEgypt\HijriConverter;
use Elmenofy\HijriEgypt\Holiday;
use Elmenofy\HijriEgypt\Tests\TestCase;

class EgyptianHolidaysTest extends TestCase
{
    /**
     * @param  array<string, mixed>  $config
     */
    private function holidays(array $config = []): EgyptianHolidays
    {
        $config = array_replace_recursive([
            'timezone' => 'Africa/Cairo',
            'locale' => 'en',
            'holidays' => [],
            'overrides' => [],
        ], $config);

        return new EgyptianHolidays(new HijriConverter($config), $config);
    }

    /**
     * The 2026 list, checked against the Egyptian Presidency's official
     * national holidays page and the Umm al-Qura annual tables for 1447-1448.
     *
     * @return array<string, array{0: string, 1: string}>
     */
    public static function expected2026(): array
    {
        return [
            'coptic christmas' => ['2026-01-07', 'coptic_christmas'],
            'police day' => ['2026-01-25', 'police_day'],
            'eid al-fitr day 1' => ['2026-03-20', 'eid_al_fitr'],
            'eid al-fitr day 2' => ['2026-03-21', 'eid_al_fitr'],
            'eid al-fitr day 3' => ['2026-03-22', 'eid_al_fitr'],
            'sham el nessim' => ['2026-04-13', 'sham_el_nessim'],
            'sinai liberation' => ['2026-04-25', 'sinai_liberation_day'],
            'labour day' => ['2026-05-01', 'labour_day'],
            'arafat day' => ['2026-05-26', 'arafat_day'],
            'eid al-adha day 1' => ['2026-05-27', 'eid_al_adha'],
            'eid al-adha day 2' => ['2026-05-28', 'eid_al_adha'],
            'eid al-adha day 3' => ['2026-05-29', 'eid_al_adha'],
            'eid al-adha day 4' => ['2026-05-30', 'eid_al_adha'],
            'islamic new year' => ['2026-06-16', 'islamic_new_year'],
            'june 30 revolution' => ['2026-06-30', 'june_30_revolution'],
            'july 23 revolution' => ['2026-07-23', 'july_23_revolution'],
            'prophets birthday' => ['2026-08-25', 'prophets_birthday'],
            'armed forces day' => ['2026-10-06', 'armed_forces_day'],
        ];
    }

    public function test_the_2026_calendar_matches_the_verified_dates(): void
    {
        $actual = array_map(
            static fn (Holiday $holiday): array => [$holiday->iso(), $holiday->key],
            $this->holidays()->forYear(2026),
        );

        $this->assertSame(array_values(self::expected2026()), $actual);
    }

    public function test_hijri_holidays_carry_their_hijri_date(): void
    {
        $byDate = [];

        foreach ($this->holidays()->forYear(2026) as $holiday) {
            $byDate[$holiday->iso()] = $holiday;
        }

        $this->assertSame('1447-10-01', $byDate['2026-03-20']->hijriDate);
        $this->assertSame('1447-12-09', $byDate['2026-05-26']->hijriDate);
        $this->assertSame('1447-12-10', $byDate['2026-05-27']->hijriDate);
        $this->assertSame('1448-01-01', $byDate['2026-06-16']->hijriDate);
        $this->assertSame('1448-03-12', $byDate['2026-08-25']->hijriDate);
        $this->assertNull($byDate['2026-01-07']->hijriDate);
        $this->assertSame(Holiday::TYPE_HIJRI, $byDate['2026-03-20']->type);
        $this->assertSame(Holiday::TYPE_FIXED, $byDate['2026-01-07']->type);
        $this->assertSame(Holiday::TYPE_COPTIC, $byDate['2026-04-13']->type);
    }

    public function test_the_2027_eid_dates(): void
    {
        $holidays = $this->holidays()->forYear(2027);
        $dates = [];

        foreach ($holidays as $holiday) {
            $dates[$holiday->key][] = $holiday->iso();
        }

        $this->assertSame(['2027-03-09', '2027-03-10', '2027-03-11'], $dates['eid_al_fitr']);
        $this->assertSame(['2027-05-15'], $dates['arafat_day']);
        $this->assertSame(['2027-05-16', '2027-05-17', '2027-05-18', '2027-05-19'], $dates['eid_al_adha']);
        $this->assertSame(['2027-06-06'], $dates['islamic_new_year']);
        $this->assertSame(['2027-05-03'], $dates['sham_el_nessim']);
    }

    public function test_names_are_available_in_english_and_arabic(): void
    {
        $holidays = $this->holidays();
        $eid = null;

        foreach ($holidays->forYear(2026) as $holiday) {
            if ($holiday->key === 'eid_al_fitr') {
                $eid = $holiday;
                break;
            }
        }

        $this->assertNotNull($eid);
        $this->assertSame('Eid al-Fitr', $eid->name());
        $this->assertSame('Eid al-Fitr', $eid->name('en'));
        $this->assertSame('عيد الفطر المبارك', $eid->name('ar'));
        $this->assertSame('Eid al-Fitr', $holidays->nameFor('2026-03-20'));
        $this->assertSame('عيد الفطر المبارك', $holidays->nameFor('2026-03-20', 'ar'));
    }

    public function test_overrides_replace_the_calculated_days_with_the_observed_ones(): void
    {
        $holidays = $this->holidays([
            'overrides' => [
                'eid_al_fitr:2026' => ['2026-03-19', '2026-03-20', '2026-03-21', '2026-03-22', '2026-03-23'],
                'eid_al_adha:2026' => ['2026-05-27', '2026-05-28', '2026-05-29', '2026-05-30', '2026-05-31'],
                'labour_day:2026' => '2026-05-07',
                'armed_forces_day:2027' => '2027-10-07',
            ],
        ]);

        $dates = [];

        foreach ($holidays->forYear(2026) as $holiday) {
            $dates[$holiday->key][] = $holiday->iso();
        }

        $this->assertSame(
            ['2026-03-19', '2026-03-20', '2026-03-21', '2026-03-22', '2026-03-23'],
            $dates['eid_al_fitr'],
        );
        $this->assertSame(['2026-05-27', '2026-05-28', '2026-05-29', '2026-05-30', '2026-05-31'], $dates['eid_al_adha']);
        $this->assertSame(['2026-05-07'], $dates['labour_day']);
        // An override for another year is ignored.
        $this->assertSame(['2026-10-06'], $dates['armed_forces_day']);
    }

    public function test_a_holiday_can_be_switched_off(): void
    {
        $holidays = $this->holidays(['holidays' => ['eid_al_fitr' => false, 'sham_el_nessim' => false]]);

        $keys = array_map(static fn (Holiday $holiday): string => $holiday->key, $holidays->forYear(2026));

        $this->assertNotContains('eid_al_fitr', $keys);
        $this->assertNotContains('sham_el_nessim', $keys);
        $this->assertContains('eid_al_adha', $keys);
        $this->assertCount(14, $keys);
    }

    public function test_lookups(): void
    {
        $holidays = $this->holidays();

        $this->assertTrue($holidays->isHoliday('2026-03-20'));
        $this->assertFalse($holidays->isHoliday('2026-03-19'));
        $this->assertSame('Eid al-Fitr', $holidays->nameFor('2026-03-21'));
        $this->assertSame('', $holidays->nameFor('2026-03-19'));

        $on = $holidays->on('2026-05-27');
        $this->assertCount(1, $on);
        $this->assertSame('eid_al_adha', $on[0]->key);

        $between = $holidays->between('2026-05-01', '2026-06-30');
        $this->assertSame(
            ['2026-05-01', '2026-05-26', '2026-05-27', '2026-05-28', '2026-05-29', '2026-05-30', '2026-06-16', '2026-06-30'],
            array_map(static fn (Holiday $holiday): string => $holiday->iso(), $between),
        );

        $next = $holidays->next('2026-03-21');
        $this->assertNotNull($next);
        $this->assertSame('2026-03-21', $next->iso());

        $next = $holidays->next('2026-03-23');
        $this->assertNotNull($next);
        $this->assertSame('2026-04-13', $next->iso());
    }

    public function test_it_keeps_working_outside_the_hijri_range(): void
    {
        $holidays = $this->holidays();

        // 1920 is before the Umm al-Qura table starts: only the fixed days remain.
        $this->assertCount(8, $holidays->forYear(1920));

        // And far in the future nothing throws either.
        $this->assertIsArray($holidays->forYear(2200));
    }

    public function test_the_boundary_years_of_the_hijri_table(): void
    {
        $holidays = $this->holidays();

        // The table starts on 1937-03-14, so the Islamic New Year of 1356 is
        // still part of the 1937 list, and so is Eid al-Fitr of that year.
        $first = $holidays->forYear(1937);
        $this->assertCount(13, $first);
        $this->assertSame(['1937-03-14', 'islamic_new_year', '1356-01-01'], [$first[2]->iso(), $first[2]->key, $first[2]->hijriDate]);
        $this->assertSame(['1937-12-04', 'eid_al_fitr', '1356-10-01'], [$first[10]->iso(), $first[10]->key, $first[10]->hijriDate]);

        // And it ends on 2077-11-16, so the last year keeps the Islamic
        // holidays that fall before that date.
        $last = $holidays->forYear(2077);
        $this->assertCount(17, $last);
        $this->assertLessThanOrEqual('2077-11-16', end($last)->iso());
    }

    public function test_the_known_keys_are_listed(): void
    {
        $keys = $this->holidays()->keys();

        $this->assertContains('eid_al_fitr', $keys);
        $this->assertContains('sham_el_nessim', $keys);
        $this->assertCount(13, $keys);
    }
}
