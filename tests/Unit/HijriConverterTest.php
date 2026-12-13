<?php

declare(strict_types=1);

namespace Elmenofy\HijriEgypt\Tests\Unit;

use DateTimeImmutable;
use Elmenofy\HijriEgypt\HijriConverter;
use Elmenofy\HijriEgypt\HijriDate;
use Elmenofy\HijriEgypt\Tests\TestCase;

class HijriConverterTest extends TestCase
{
    public function test_it_converts_both_ways(): void
    {
        $converter = new HijriConverter();

        $hijri = $converter->toHijri('2026-02-18');

        $this->assertInstanceOf(HijriDate::class, $hijri);
        $this->assertSame('1447-09-01', $hijri->iso());
        $this->assertSame('2026-02-18', $converter->toGregorian('1447-09-01')->format('Y-m-d'));
        $this->assertSame('2026-02-18', $converter->toGregorian($hijri)->format('Y-m-d'));
        $this->assertSame('2026-02-18', $converter->toGregorian([1447, 9, 1])->format('Y-m-d'));
    }

    public function test_it_accepts_datetime_objects(): void
    {
        $converter = new HijriConverter();

        $this->assertSame(
            '1447-09-01',
            $converter->toHijri(new DateTimeImmutable('2026-02-18 15:00:00'))->iso(),
        );
    }

    public function test_it_formats_with_the_defaults(): void
    {
        $converter = new HijriConverter(['format' => 'Y/m/d', 'locale' => 'ar']);

        $this->assertSame('1447/09/01', $converter->format('2026-02-18'));
        $this->assertSame('1 Ramadan 1447', $converter->format('2026-02-18', 'j F Y', 'en'));
        $this->assertSame('1 رمضان 1447', $converter->format('2026-02-18', 'j F Y'));
    }

    public function test_the_timezone_default_comes_from_the_config(): void
    {
        $converter = new HijriConverter(['timezone' => 'Africa/Cairo']);
        $moment = new DateTimeImmutable('2026-02-17 22:30:00');

        $this->assertSame('Africa/Cairo', $converter->resolveTimezone()->getName());
        $this->assertSame('1447-09-01', $converter->toHijri($moment)->iso());
    }

    public function test_it_reports_the_supported_range_and_month_lengths(): void
    {
        $converter = new HijriConverter();

        $this->assertSame(['from' => 1356, 'to' => 1500], $converter->hijriRange());
        $this->assertSame(['from' => '1937-03-14', 'to' => '2077-11-16'], $converter->gregorianRange());
        $this->assertSame(30, $converter->monthLength(1447, 9));
        $this->assertTrue($converter->isValid(1447, 9, 30));
        $this->assertFalse($converter->isValid(1447, 10, 30));
        $this->assertTrue($converter->isLeapYear(1447));
    }
}
