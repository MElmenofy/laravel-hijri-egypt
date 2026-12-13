# Changelog

All notable changes to `laravel-hijri-egypt` are documented in this file.

The format follows [Keep a Changelog](https://keepachangelog.com/en/1.1.0/), and this project adheres to [Semantic Versioning](https://semver.org/spec/v2.0.0.html).

## [1.1.0] - 2026-12-13

### Added

- Laravel 13 support: the illuminate constraints now accept `^13.0` and the CI matrix runs PHP 8.3 and 8.4 against Laravel 13 with Testbench 11.

### Changed

- `phpunit/phpunit` in `require-dev` now allows `^12.0`.

## [1.0.0] - 2026-12-13

### Added

- Umm al-Qura (Hijri) to Gregorian and Gregorian to Hijri conversion for 1356-1500 AH (1937-03-14 to 2077-11-16), using the CLDR `islamic-umalqura` month table.
- `HijriDate` value object with format tokens, English and Arabic month and weekday names, day arithmetic and JSON serialisation.
- `HijriConverter` service with configurable timezone, default format and default language.
- `EgyptianHolidays` calculator: seven fixed anniversaries, the Islamic holidays (Islamic New Year, Mawlid, Eid al-Fitr, Arafat Day, Eid al-Adha) and Sham El Nessim, with per-holiday switches and per-year overrides for the officially observed days.
- `Hijri` facade, config file, Blade directives (`@hijri`, `@hijriHoliday`, `@isHoliday`, `@endIsHoliday`).
- `Rules\HijriDate` validation rule with an optional Hijri year range, and the `hijri_date` string rule, with English and Arabic messages.
- Test suite of 235 tests and 190k assertions, including every supported day round-tripped and 158 reference conversions from ICU.
- GitHub Actions workflow: PHP 8.1-8.4 against Laravel 10-12, plus a lowest-dependencies job.
