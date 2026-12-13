<?php

declare(strict_types=1);

namespace Elmenofy\HijriEgypt\Tests\Unit;

use DateTimeImmutable;
use DateTimeZone;
use Elmenofy\HijriEgypt\Exceptions\InvalidHijriDate;
use Elmenofy\HijriEgypt\Exceptions\OutOfRangeException;
use Elmenofy\HijriEgypt\HijriDate;
use Elmenofy\HijriEgypt\Tests\TestCase;

class HijriDateTest extends TestCase
{
    public function test_it_exposes_its_parts(): void
    {
        $date = new HijriDate(1447, 9, 1);

        $this->assertSame(1447, $date->year);
        $this->assertSame(9, $date->month);
        $this->assertSame(1, $date->day);
        $this->assertSame('1447-09-01', $date->iso());
        $this->assertSame('1447-09-01', (string) $date);
    }

    public function test_it_converts_to_gregorian(): void
    {
        $this->assertSame('2026-02-18', (new HijriDate(1447, 9, 1))->toGregorian()->format('Y-m-d'));
        $this->assertSame('2026-02-18 00:00:00', (new HijriDate(1447, 9, 1))->toGregorian()->format('Y-m-d H:i:s'));
    }

    public function test_it_converts_from_gregorian(): void
    {
        $this->assertSame('1447-09-01', HijriDate::fromGregorian('2026-02-18')->iso());
        $this->assertSame('1447-09-01', HijriDate::fromGregorian(new DateTimeImmutable('2026-02-18'))->iso());
    }

    public function test_the_timezone_decides_which_day_a_moment_belongs_to(): void
    {
        // 22:30 UTC on 17 February is already 00:30 on 18 February in Cairo.
        $moment = new DateTimeImmutable('2026-02-17 22:30:00', new DateTimeZone('UTC'));

        $this->assertSame('1447-09-01', HijriDate::fromGregorian($moment, 'Africa/Cairo')->iso());
        $this->assertSame('1447-08-29', HijriDate::fromGregorian($moment, 'UTC')->iso());
    }

    public function test_it_formats_with_english_names(): void
    {
        $date = new HijriDate(1447, 9, 1);

        $this->assertSame('1 Ramadan 1447', $date->format());
        $this->assertSame('01/09/1447', $date->format('d/m/Y'));
        $this->assertSame('1-9-47', $date->format('j-n-y'));
        $this->assertSame('Ramadan', $date->format('F'));
        $this->assertSame('Ram', $date->format('M'));
        $this->assertSame('Wednesday', $date->format('l'));
        $this->assertSame('Wed', $date->format('D'));
    }

    public function test_it_formats_with_arabic_names(): void
    {
        $date = new HijriDate(1447, 9, 1);

        $this->assertSame('1 رمضان 1447', $date->format('j F Y', 'ar'));
        $this->assertSame('الأربعاء', $date->format('l', 'ar'));
        $this->assertSame('رمضان', $date->monthName('ar'));
        $this->assertSame('ذو الحجة', (new HijriDate(1447, 12, 10))->monthName('ar'));
        $this->assertSame('Dhu al-Hijjah', (new HijriDate(1447, 12, 10))->monthName('en'));
    }

    public function test_parsing(): void
    {
        $this->assertSame('1447-09-01', HijriDate::parse('1447-09-01')->iso());
        $this->assertSame('1447-09-01', HijriDate::parse('1447/9/1')->iso());
        $this->assertSame('1447-09-01', HijriDate::parse(' 1447-09-01 ')->iso());
        $this->assertSame('1447-09-01', HijriDate::parse([1447, 9, 1])->iso());
        $this->assertSame('1447-09-01', HijriDate::parse(['year' => 1447, 'month' => 9, 'day' => 1])->iso());
    }

    public function test_it_rejects_values_that_are_not_hijri_dates(): void
    {
        $this->expectException(InvalidHijriDate::class);

        HijriDate::parse('2026-02-18-extra');
    }

    public function test_it_rejects_an_impossible_day(): void
    {
        $this->expectException(InvalidHijriDate::class);

        new HijriDate(1447, 9, 31);
    }

    public function test_it_rejects_a_year_outside_the_table(): void
    {
        $this->expectException(OutOfRangeException::class);

        new HijriDate(1501, 1, 1);
    }

    public function test_month_and_year_metadata(): void
    {
        $this->assertSame(30, (new HijriDate(1447, 9, 1))->monthLength());
        $this->assertSame(29, (new HijriDate(1447, 10, 1))->monthLength());
        $this->assertTrue((new HijriDate(1447, 9, 1))->isLeapYear());
        $this->assertSame(238, (new HijriDate(1447, 9, 1))->dayOfYear());
        $this->assertSame(3, (new HijriDate(1447, 9, 1))->dayOfWeek());
    }

    public function test_arithmetic_and_comparisons(): void
    {
        $date = new HijriDate(1447, 9, 1);

        $this->assertSame('1447-10-01', $date->addDays(30)->iso());
        $this->assertSame('1447-08-29', $date->subDays(1)->iso());
        $this->assertSame('1447-08-28', $date->addDays(-2)->iso());
        $this->assertSame(30, $date->diffInDays(new HijriDate(1447, 10, 1)));
        $this->assertSame(-30, (new HijriDate(1447, 10, 1))->diffInDays($date));
        $this->assertTrue($date->equals(new HijriDate(1447, 9, 1)));
        $this->assertTrue($date->isBefore(new HijriDate(1447, 9, 2)));
        $this->assertTrue($date->isAfter(new HijriDate(1447, 8, 29)));
        $this->assertFalse($date->isBefore($date));
    }

    public function test_it_serialises_to_an_array_and_to_json(): void
    {
        $date = new HijriDate(1447, 9, 1);

        $this->assertSame([
            'year' => 1447,
            'month' => 9,
            'day' => 1,
            'iso' => '1447-09-01',
            'month_name' => 'Ramadan',
            'month_name_ar' => 'رمضان',
        ], $date->toArray());

        $this->assertSame(
            '{"year":1447,"month":9,"day":1,"iso":"1447-09-01","month_name":"Ramadan","month_name_ar":"\u0631\u0645\u0636\u0627\u0646"}',
            json_encode($date),
        );
    }
}
