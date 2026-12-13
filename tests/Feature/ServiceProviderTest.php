<?php

declare(strict_types=1);

namespace Elmenofy\HijriEgypt\Tests\Feature;

use Elmenofy\HijriEgypt\EgyptianHolidays;
use Elmenofy\HijriEgypt\Facades\Hijri;
use Elmenofy\HijriEgypt\HijriConverter;
use Elmenofy\HijriEgypt\HijriServiceProvider;
use Elmenofy\HijriEgypt\Rules\HijriDate;
use Elmenofy\HijriEgypt\Tests\TestCase;
use Illuminate\Support\Facades\Blade;
use Illuminate\Support\Facades\Validator;

class ServiceProviderTest extends TestCase
{
    protected function getEnvironmentSetUp($app): void
    {
        $app['config']->set('app.timezone', 'Africa/Cairo');
        $app['config']->set('hijri-egypt.timezone', 'Africa/Cairo');
    }

    public function test_the_container_binds_the_converter_and_the_holiday_calculator(): void
    {
        $this->assertInstanceOf(HijriConverter::class, $this->app->make(HijriConverter::class));
        $this->assertInstanceOf(HijriConverter::class, $this->app->make('hijri-egypt'));
        $this->assertInstanceOf(EgyptianHolidays::class, $this->app->make(EgyptianHolidays::class));
        $this->assertInstanceOf(EgyptianHolidays::class, $this->app->make('hijri-egypt.holidays'));
        $this->assertSame($this->app->make(HijriConverter::class), $this->app->make(HijriConverter::class));
    }

    public function test_the_facade_converts_dates(): void
    {
        $this->assertSame('1447-09-01', Hijri::toHijri('2026-02-18')->iso());
        $this->assertSame('2026-02-18', Hijri::toGregorian('1447-09-01')->format('Y-m-d'));
        $this->assertSame('1 Ramadan 1447', Hijri::format('2026-02-18'));
    }

    public function test_the_config_controls_the_default_format_and_language(): void
    {
        $this->app['config']->set('hijri-egypt.format', 'd/m/Y');
        $this->app['config']->set('hijri-egypt.locale', 'ar');
        $this->app->forgetInstance(HijriConverter::class);

        $this->assertSame('01/09/1447', Hijri::format('2026-02-18'));
        $this->assertSame('1 رمضان 1447', Hijri::format('2026-02-18', 'j F Y'));
    }

    public function test_the_blade_directives(): void
    {
        $compiler = $this->app->make('blade.compiler');

        $this->assertSame(
            '1 Ramadan 1447',
            trim($compiler->render('@hijri($date)', ['date' => '2026-02-18'])),
        );

        // Format tokens are Hijri tokens, so this prints the Hijri date.
        $this->assertSame(
            '1447/09/01',
            trim($compiler->render("@hijri('2026-02-18', 'Y/m/d')")),
        );

        $this->assertSame(
            'Eid al-Fitr',
            trim($compiler->render("@hijriHoliday('2026-03-20')")),
        );

        $this->assertSame(
            'holiday',
            trim($compiler->render("@isHoliday('2026-03-20') holiday @endIsHoliday")),
        );

        $this->assertSame(
            '',
            trim($compiler->render("@isHoliday('2026-03-19') holiday @endIsHoliday")),
        );
    }

    public function test_the_rule_object(): void
    {
        $this->assertTrue(Validator::make(['d' => '1447-09-01'], ['d' => [new HijriDate()]])->passes());
        $this->assertFalse(Validator::make(['d' => '1447-10-30'], ['d' => [new HijriDate()]])->passes());
        $this->assertFalse(Validator::make(['d' => '2026-02-18'], ['d' => [new HijriDate()]])->passes());
        $this->assertTrue(Validator::make(['d' => '1447-09-01'], ['d' => [new HijriDate(1440, 1450)]])->passes());
        $this->assertFalse(Validator::make(['d' => '1447-09-01'], ['d' => [new HijriDate(1450, 1460)]])->passes());
    }

    public function test_the_rule_rejects_an_empty_value(): void
    {
        $failures = [];

        (new HijriDate())->validate('d', '', function (string $message) use (&$failures): void {
            $failures[] = $message;
        });

        $this->assertCount(1, $failures);
        $this->assertStringContainsString('valid Hijri date', $failures[0]);
    }

    public function test_the_string_rule(): void
    {
        $this->requiresMbSplit();

        $this->assertTrue(Validator::make(['d' => '1447-09-01'], ['d' => 'hijri_date'])->passes());
        $this->assertFalse(Validator::make(['d' => '1447-10-30'], ['d' => 'hijri_date'])->passes());

        $this->assertStringContainsString(
            'valid Hijri date',
            Validator::make(['d' => 'nope'], ['d' => 'hijri_date'])->errors()->first('d'),
        );
    }

    public function test_the_rule_speaks_arabic_when_the_locale_is_arabic(): void
    {
        $this->app->setLocale('ar');

        $message = Validator::make(['d' => 'nope'], ['d' => [new HijriDate()]])->errors()->first('d');

        $this->assertStringContainsString('تاريخًا هجريًا', $message);
    }

    public function test_the_string_rule_message_follows_the_locale_at_validation_time(): void
    {
        $this->requiresMbSplit();

        $this->app->setLocale('ar');

        $message = Validator::make(['d' => 'nope'], ['d' => 'hijri_date'])->errors()->first('d');

        $this->assertStringContainsString('تاريخًا هجريًا', $message);
    }

    /**
     * Laravel's rule parser calls mb_split(), which some stripped-down PHP
     * builds leave out. Skip rather than fail the suite on such a build.
     */
    private function requiresMbSplit(): void
    {
        if (! function_exists('mb_split')) {
            $this->markTestSkipped('This PHP build has no mb_split(), which the rule parser needs.');
        }
    }

    public function test_the_config_and_translations_can_be_published(): void
    {
        $config = HijriServiceProvider::pathsToPublish(HijriServiceProvider::class, 'hijri-egypt-config');
        $lang = HijriServiceProvider::pathsToPublish(HijriServiceProvider::class, 'hijri-egypt-lang');

        $this->assertNotEmpty($config);
        $this->assertNotEmpty($lang);
        $this->assertStringEndsWith('hijri-egypt.php', array_key_first($config));
        $this->assertStringContainsString('vendor/hijri-egypt', array_values($lang)[0]);
    }

    public function test_the_translation_files_are_loaded(): void
    {
        $this->assertNotSame('hijri-egypt::validation.hijri_date', trans('hijri-egypt::validation.hijri_date'));
        $this->assertNotSame('hijri-egypt::validation.hijri_date_range', trans('hijri-egypt::validation.hijri_date_range'));
    }
}
