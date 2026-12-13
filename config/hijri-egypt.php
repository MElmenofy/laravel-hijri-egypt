<?php

declare(strict_types=1);

return [

    /*
    |--------------------------------------------------------------------------
    | Timezone
    |--------------------------------------------------------------------------
    |
    | Timezone used when a date is given as a string, when "today" is
    | resolved, and for the Gregorian side of every holiday. Leave it null to
    | use the application timezone (config('app.timezone')).
    |
    */

    'timezone' => null,

    /*
    |--------------------------------------------------------------------------
    | Default language and format
    |--------------------------------------------------------------------------
    |
    | Used by HijriConverter::format() when no language or format is passed.
    | Supported languages: "en", "ar". Format tokens are documented in the
    | README (Y y m n d j F M l D).
    |
    */

    'locale' => 'en',

    'format' => 'j F Y',

    /*
    |--------------------------------------------------------------------------
    | Egyptian public holidays
    |--------------------------------------------------------------------------
    |
    | Every key here can be switched off by setting it to false. Keys are the
    | ones documented in the README; the calculator ignores unknown keys.
    |
    */

    'holidays' => [
        // Fixed Gregorian dates
        'coptic_christmas' => true,        // 7 January
        'police_day' => true,              // 25 January
        'sinai_liberation_day' => true,    // 25 April
        'labour_day' => true,              // 1 May
        'june_30_revolution' => true,      // 30 June
        'july_23_revolution' => true,      // 23 July
        'armed_forces_day' => true,        // 6 October

        // Umm al-Qura (Hijri) dates
        'islamic_new_year' => true,        // 1 Muharram
        'prophets_birthday' => true,       // 12 Rabi' al-Awwal
        'eid_al_fitr' => true,             // 1-3 Shawwal
        'arafat_day' => true,              // 9 Dhu al-Hijjah
        'eid_al_adha' => true,             // 10-13 Dhu al-Hijjah

        // Coptic Easter Monday
        'sham_el_nessim' => true,          // Monday after Orthodox Easter
    ],

    /*
    |--------------------------------------------------------------------------
    | Observed-date overrides
    |--------------------------------------------------------------------------
    |
    | The calculator returns the statutory dates: fixed anniversaries and the
    | Umm al-Qura dates of the Hijri holidays. The Egyptian cabinet routinely
    | moves midweek holidays to the nearest Thursday and stretches the two
    | Eids across the weekend, and religious dates follow the local sighting.
    | When you need the officially observed days, pin them here.
    |
    | Key: "<holiday key>:<Gregorian year>", value: one date or a list of
    | dates ("Y-m-d" strings or DateTimeInterface instances). An override
    | replaces every date the calculator produced for that key in that year.
    |
    | Example, the officially observed 2026 days:
    |
    |   'overrides' => [
    |       'eid_al_fitr:2026' => ['2026-03-19', '2026-03-20', '2026-03-21', '2026-03-22', '2026-03-23'],
    |       'eid_al_adha:2026' => ['2026-05-27', '2026-05-28', '2026-05-29', '2026-05-30', '2026-05-31'],
    |       'labour_day:2026' => '2026-05-07',
    |   ],
    |
    */

    'overrides' => [],

];
