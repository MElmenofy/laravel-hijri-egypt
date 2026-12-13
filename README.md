# Laravel Hijri Egypt

Umm al-Qura (Hijri) calendar conversion and Egyptian public holidays for Laravel.

Convert dates in both directions, print Hijri dates with English or Arabic month names, ask whether a day is a public holiday in Egypt, and validate Hijri input. The package needs no `ext-intl`, no `ext-calendar` and no database.

```php
use Elmenofy\HijriEgypt\Facades\Hijri;

Hijri::toHijri('2026-02-18')->iso();          // "1447-09-01"
Hijri::format('2026-02-18');                  // "1 Ramadan 1447"
Hijri::format('2026-02-18', 'j F Y', 'ar');   // "1 رمضان 1447"
Hijri::toGregorian('1447-12-10')->format('Y-m-d'); // "2026-05-27"
```

- **Umm al-Qura, not arithmetic.** Month lengths come from the official table (CLDR `islamic-umalqura`), so the dates match what Saudi Arabia and most Arabic software show, instead of a 30-year cycle approximation.
- **Both directions**, with an immutable `HijriDate` value object, formatting tokens, Arabic month and weekday names, and day arithmetic.
- **Egyptian public holidays**: fixed anniversaries, the Islamic holidays computed from the Umm al-Qura calendar, and Sham El Nessim from the Coptic Easter date.
- **Laravel integration**: facade, config file, Blade directives, a validation rule and a string validation rule.
- **Tested**: 235 tests, including every one of the 51,383 supported days converted and converted back, and a fixture of reference dates from ICU.

## Requirements

- PHP 8.1 or newer
- Laravel 10, 11, 12 or 13 (the package also works outside Laravel: the converter and the holiday calculator are plain classes)

## Installation

```bash
composer require elmenofy/laravel-hijri-egypt
```

Laravel finds the service provider and the `Hijri` alias through package discovery. Publish the config file if you want to change defaults:

```bash
php artisan vendor:publish --tag=hijri-egypt-config
php artisan vendor:publish --tag=hijri-egypt-lang
```

## Configuration

`config/hijri-egypt.php`:

| Key | Default | What it does |
| --- | --- | --- |
| `timezone` | `null` | Timezone for string dates, "today" and the Gregorian side of holidays. `null` uses the app timezone. |
| `locale` | `'en'` | Default language for month and weekday names (`en` or `ar`). |
| `format` | `'j F Y'` | Default format used by `Hijri::format()` and `@hijri`. |
| `holidays` | all `true` | Switch individual holidays off by setting them to `false`. |
| `overrides` | `[]` | Pin the officially observed days for a given year (see below). |

## Converting

```php
use Elmenofy\HijriEgypt\HijriConverter;
use Elmenofy\HijriEgypt\HijriDate;

$converter = app(HijriConverter::class);

// Gregorian to Hijri: accepts a string, a DateTimeInterface, a Carbon instance
$converter->toHijri('2026-02-18');                 // HijriDate 1447-09-01
$converter->toHijri(now());                        // today, in the configured timezone

// Hijri to Gregorian: accepts a HijriDate, "1447-09-01" or [1447, 9, 1]
$converter->toGregorian('1447-12-10')->format('Y-m-d');  // "2026-05-27"
$converter->toGregorian([1447, 12, 10]);

// Without Laravel
$hijri = HijriDate::fromGregorian('2026-02-18');
$hijri->toGregorian()->format('Y-m-d');            // "2026-02-18"
```

The timezone decides which day a moment belongs to, which matters for anything timestamped late in the evening:

```php
$moment = new DateTimeImmutable('2026-02-17 22:30:00', new DateTimeZone('UTC'));

HijriDate::fromGregorian($moment, 'Africa/Cairo')->iso();  // "1447-09-01"
HijriDate::fromGregorian($moment, 'UTC')->iso();           // "1447-08-29"
```

### The `HijriDate` object

```php
$date = new HijriDate(1447, 9, 1);

$date->iso();                 // "1447-09-01"
$date->format('d/m/Y');       // "01/09/1447"
$date->format('j F Y', 'ar'); // "1 رمضان 1447"
$date->monthName();           // "Ramadan"
$date->dayName('ar');         // "الأربعاء"
$date->monthLength();         // 30
$date->dayOfWeek();           // 3 (0 is Sunday)
$date->dayOfYear();           // 238
$date->addDays(30)->iso();    // "1447-10-01"
$date->diffInDays(new HijriDate(1447, 10, 1)); // 30
$date->isBefore(new HijriDate(1447, 9, 2));    // true
json_encode($date);           // {"year":1447,"month":9,"day":1,"iso":"1447-09-01",...}
```

A date that does not exist in the calendar throws `Elmenofy\HijriEgypt\Exceptions\InvalidHijriDate` (`1447-10-30`, when Shawwal has 29 days). A date outside the supported range throws `OutOfRangeException`.

### Format tokens

`HijriDate::format()` uses its own tokens, not PHP's `date()` tokens. Everything that is not a token is printed as written.

| Token | English | Arabic |
| --- | --- | --- |
| `Y` | 1447 | 1447 |
| `y` | 47 | 47 |
| `m` | 09 | 09 |
| `n` | 9 | 9 |
| `d` | 01 | 01 |
| `j` | 1 | 1 |
| `F` | Ramadan | رمضان |
| `M` | Ram | رمضان |
| `l` | Wednesday | الأربعاء |
| `D` | Wed | الأربعاء |

Digits are always Western. `@hijri($date, 'Y/m/d')` therefore prints the Hijri date, not the Gregorian one.

## Egyptian public holidays

```php
use Elmenofy\HijriEgypt\EgyptianHolidays;

$holidays = app(EgyptianHolidays::class);

$holidays->forYear(2026);                       // all holidays in 2026, sorted
$holidays->between('2026-05-01', '2026-06-30'); // a window, sorted
$holidays->on('2026-03-20');                    // Holiday[] for that day
$holidays->isHoliday('2026-04-13');             // true
$holidays->nameFor('2026-03-20');               // "Eid al-Fitr"
$holidays->nameFor('2026-03-20', 'ar');         // "عيد الفطر المبارك"
$holidays->next('2026-06-20');                  // the next Holiday, or null
```

Each `Holiday` carries `key`, `name`, `nameAr`, `date`, `type` (`fixed`, `hijri`, `coptic`) and, for the Islamic ones, the `hijriDate` it was computed from.

`forYear(2026)` returns, in order:

| Date | Holiday | Hijri date |
| --- | --- | --- |
| 2026-01-07 | Coptic Christmas Day | |
| 2026-01-25 | January 25 Revolution and National Police Day | |
| 2026-03-20 | Eid al-Fitr | 1447-10-01 |
| 2026-03-21 | Eid al-Fitr | 1447-10-02 |
| 2026-03-22 | Eid al-Fitr | 1447-10-03 |
| 2026-04-13 | Sham El Nessim (Spring Festival) | |
| 2026-04-25 | Sinai Liberation Day | |
| 2026-05-01 | Labour Day | |
| 2026-05-26 | Arafat Day | 1447-12-09 |
| 2026-05-27 | Eid al-Adha | 1447-12-10 |
| 2026-05-28 | Eid al-Adha | 1447-12-11 |
| 2026-05-29 | Eid al-Adha | 1447-12-12 |
| 2026-05-30 | Eid al-Adha | 1447-12-13 |
| 2026-06-16 | Islamic New Year | 1448-01-01 |
| 2026-06-30 | June 30 Revolution | |
| 2026-07-23 | July 23 Revolution Day | |
| 2026-08-25 | Prophet Muhammad's Birthday | 1448-03-12 |
| 2026-10-06 | Armed Forces Day | |

Holiday keys: `coptic_christmas`, `police_day`, `sinai_liberation_day`, `labour_day`, `june_30_revolution`, `july_23_revolution`, `armed_forces_day`, `islamic_new_year`, `prophets_birthday`, `eid_al_fitr`, `arafat_day`, `eid_al_adha`, `sham_el_nessim`.

### The days that are actually observed

The table above is the statutory calendar: the fixed anniversaries, the Umm al-Qura dates of the Islamic holidays, and the Monday after Coptic Easter. What the country actually takes off can differ:

- The cabinet moves most midweek holidays to the nearest Thursday (in 2026 the police day, labour day, Islamic New Year, June 30 and the Mawlid were all moved).
- The two Eids are stretched over the weekend (Eid al-Adha 2026 ran 27 to 31 May).
- The Islamic dates depend on the local moon sighting, so Egypt can be a day off from the Umm al-Qura calculation.

Pin the observed days per year when that matters:

```php
// config/hijri-egypt.php
'overrides' => [
    'eid_al_fitr:2026' => ['2026-03-19', '2026-03-20', '2026-03-21', '2026-03-22', '2026-03-23'],
    'eid_al_adha:2026' => ['2026-05-27', '2026-05-28', '2026-05-29', '2026-05-30', '2026-05-31'],
    'labour_day:2026' => '2026-05-07',
    'police_day:2026' => '2026-01-29',
    'islamic_new_year:2026' => '2026-06-18',
    'june_30_revolution:2026' => '2026-07-02',
    'prophets_birthday:2026' => '2026-08-27',
],
```

The key is `"<holiday key>:<Gregorian year>"`, the value one date or a list of dates. An override replaces every date the calculator produced for that holiday in that year. The 2026 observed dates above are the ones published by the Egyptian Presidency.

## Blade directives

```blade
{{-- 1 Ramadan 1447 --}}
@hijri($post->created_at)

{{-- 1 رمضان 1447 --}}
@hijri($post->created_at, 'j F Y', 'ar')

{{-- prints the holiday name, or nothing --}}
@hijriHoliday($invoice->due_date)

{{-- conditional block --}}
@isHoliday($invoice->due_date)
    <span class="badge">Holiday: closed</span>
@endIsHoliday
```

## Validation

```php
use Elmenofy\HijriEgypt\Rules\HijriDate;

$request->validate([
    'birth_date' => ['required', new HijriDate()],
    'start' => ['required', new HijriDate(1440, 1450)],   // optional Hijri year range
    'end' => ['required', 'hijri_date'],                  // the string rule
]);
```

Messages come from `hijri-egypt::validation.*`, in English and Arabic, so `app()->setLocale('ar')` is enough to translate them.

## Supported range and accuracy

- Supported Hijri years: 1356 to 1500 AH, which is 1937-03-14 to 2077-11-16 in the Gregorian calendar. Every month in that range is 29 or 30 days and every year 354 or 355 days.
- The conversion table is the CLDR `islamic-umalqura` dataset that ships with ICU, which is the maintained copy of the official Umm al-Qura tables. The test suite pins a fingerprint of the whole table, so it cannot drift unnoticed.
- The Islamic holidays are the calculated Umm al-Qura dates. Religious observance follows the local sighting, so a country can announce a date one day earlier or later than this package reports. That is why the `overrides` key exists.

## Testing

```bash
composer install
vendor/bin/phpunit
```

The suite covers the Gregorian day arithmetic, the full 1356-1500 table (month lengths, year lengths, continuity, every supported day converted and converted back), 158 reference conversions from ICU, the Hijri value object, the holiday calculator for 2026 and 2027, the Orthodox Easter dates from 2021 to 2030, and the Laravel integration (facade, config, Blade, validation, publishing).

GitHub Actions runs the suite on PHP 8.1 to 8.4 against Laravel 10, 11, 12 and 13, plus a lowest-dependencies job.

## Credits

- The Umm al-Qura month table is the CLDR `islamic-umalqura` data, derived from the calendars published by the Saudi calendar authority ([ummulqura.org.sa](https://www.ummulqura.org.sa/)).
- The observed 2026 Egyptian holiday dates in the examples come from the [Egyptian Presidency](https://www.presidency.eg/en/%D9%85%D8%B5%D8%B1/%D8%A7%D9%84%D8%B9%D8%B7%D9%84%D8%A7%D8%AA-%D8%A7%D9%84%D8%B1%D8%B3%D9%85%D9%8A%D8%A9/).
- Gregorian day arithmetic follows Howard Hinnant's public-domain `days_from_civil` and `civil_from_days` algorithms.

## License

MIT. See [LICENSE](LICENSE).

العربية: [README.ar.md](README.ar.md)
