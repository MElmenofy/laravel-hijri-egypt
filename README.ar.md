# Laravel Hijri Egypt

تحويل التقويم الهجري (أم القرى) والعطلات الرسمية المصرية في Laravel.

يحوّل التواريخ في الاتجاهين، ويطبع التاريخ الهجري بأسماء الشهور بالعربية أو الإنجليزية، ويجيب عن سؤال: هل هذا اليوم عطلة رسمية في مصر؟ ويصلح للتحقق من المدخلات الهجرية. الباكدج لا يحتاج `ext-intl` ولا `ext-calendar` ولا قاعدة بيانات.

```php
use Elmenofy\HijriEgypt\Facades\Hijri;

Hijri::toHijri('2026-02-18')->iso();          // "1447-09-01"
Hijri::format('2026-02-18', 'j F Y', 'ar');   // "1 رمضان 1447"
Hijri::toGregorian('1447-12-10')->format('Y-m-d'); // "2026-05-27"
```

- **تقويم أم القرى الحقيقي، لا حساب تقريبي.** أطوال الشهور من الجدول الرسمي (CLDR `islamic-umalqura`)، فالنتيجة تطابق ما تعرضه السعودية ومعظم البرامج العربية، لا دورة تقريبية.
- **الاتجاهان**: كائن `HijriDate` غير قابل للتغيير، ورموز تنسيق، وأسماء شهور وأيام بالعربية والإنجليزية، وجمع وطرح الأيام.
- **العطلات المصرية**: الأعياد الثابتة، والأعياد الإسلامية محسوبة من تقويم أم القرى، وشم النسيم من تاريخ عيد الفصح القبطي.
- **تكامل مع Laravel**: فاساد، وملف إعدادات، وتوجيهات Blade، وقاعدة تحقق.
- **مختبرة**: 235 اختبارًا، منها تحويل كل يوم مدعوم (51,383 يومًا) ثم إعادته، ومجموعة تواريخ مرجعية من ICU.

## المتطلبات

- PHP 8.1 أو أحدث
- Laravel 10 أو 11 أو 12 أو 13 (ويعمل خارج Laravel أيضًا: المحوّل وحاسبة العطلات كلاسان عاديان)

## التثبيت

```bash
composer require elmenofy/laravel-hijri-egypt
```

Laravel يتعرف على الـ service provider والـ alias `Hijri` تلقائيًا. لنشر ملف الإعدادات:

```bash
php artisan vendor:publish --tag=hijri-egypt-config
php artisan vendor:publish --tag=hijri-egypt-lang
```

## الإعدادات

`config/hijri-egypt.php`:

| المفتاح | الافتراضي | وظيفته |
| --- | --- | --- |
| `timezone` | `null` | المنطقة الزمنية للتواريخ النصية ولـ "اليوم" وللجانب الميلادي من العطلات. `null` يعني منطقة التطبيق. |
| `locale` | `'en'` | اللغة الافتراضية لأسماء الشهور والأيام (`en` أو `ar`). |
| `format` | `'j F Y'` | التنسيق الافتراضي في `Hijri::format()` و`@hijri`. |
| `holidays` | كلها `true` | إيقاف أي عطلة بجعل قيمتها `false`. |
| `overrides` | `[]` | تثبيت الأيام التي أُعلنت رسميًا في سنة معينة. |

## التحويل

```php
use Elmenofy\HijriEgypt\HijriConverter;
use Elmenofy\HijriEgypt\HijriDate;

$converter = app(HijriConverter::class);

// من الميلادي إلى الهجري: نص، أو DateTimeInterface، أو Carbon
$converter->toHijri('2026-02-18');        // HijriDate 1447-09-01
$converter->toHijri(now());

// من الهجري إلى الميلادي: HijriDate أو "1447-09-01" أو [1447, 9, 1]
$converter->toGregorian('1447-12-10')->format('Y-m-d');  // "2026-05-27"

// بدون Laravel
HijriDate::fromGregorian('2026-02-18')->iso();           // "1447-09-01"
```

المنطقة الزمنية هي التي تحدد لأي يوم ينتمي الوقت، وهذا يهم في الأوقات المتأخرة من الليل:

```php
$moment = new DateTimeImmutable('2026-02-17 22:30:00', new DateTimeZone('UTC'));

HijriDate::fromGregorian($moment, 'Africa/Cairo')->iso();  // "1447-09-01"
HijriDate::fromGregorian($moment, 'UTC')->iso();           // "1447-08-29"
```

### كائن `HijriDate`

```php
$date = new HijriDate(1447, 9, 1);

$date->iso();                  // "1447-09-01"
$date->format('j F Y', 'ar');  // "1 رمضان 1447"
$date->monthName('ar');        // "رمضان"
$date->dayName('ar');          // "الأربعاء"
$date->monthLength();          // 30
$date->addDays(30)->iso();     // "1447-10-01"
$date->diffInDays(new HijriDate(1447, 10, 1)); // 30
```

التاريخ غير الموجود في التقويم يرمي `InvalidHijriDate` (مثل `1447-10-30` وشوال 29 يومًا)، والتاريخ خارج النطاق يرمي `OutOfRangeException`.

### رموز التنسيق

`HijriDate::format()` لها رموزها الخاصة، وليست رموز `date()` في PHP. وأي حرف غير الرموز يُطبع كما هو.

| الرمز | عربي | إنجليزي |
| --- | --- | --- |
| `Y` | 1447 | 1447 |
| `y` | 47 | 47 |
| `m` | 09 | 09 |
| `n` | 9 | 9 |
| `d` | 01 | 01 |
| `j` | 1 | 1 |
| `F` | رمضان | Ramadan |
| `M` | رمضان | Ram |
| `l` | الأربعاء | Wednesday |
| `D` | الأربعاء | Wed |

الأرقام دائمًا لاتينية. لذلك `@hijri($date, 'Y/m/d')` يطبع التاريخ الهجري لا الميلادي.

## العطلات الرسمية المصرية

```php
use Elmenofy\HijriEgypt\EgyptianHolidays;

$holidays = app(EgyptianHolidays::class);

$holidays->forYear(2026);                       // كل عطلات 2026 مرتبة
$holidays->between('2026-05-01', '2026-06-30');
$holidays->on('2026-03-20');                    // Holiday[]
$holidays->isHoliday('2026-04-13');             // true
$holidays->nameFor('2026-03-20', 'ar');         // "عيد الفطر المبارك"
$holidays->next('2026-06-20');                  // العطلة التالية أو null
```

كل `Holiday` يحمل `key` و`name` و`nameAr` و`date` و`type` (`fixed` أو `hijri` أو `coptic`)، وللعطلات الإسلامية `hijriDate` الذي حُسبت منه.

مفاتيح العطلات: `coptic_christmas`, `police_day`, `sinai_liberation_day`, `labour_day`, `june_30_revolution`, `july_23_revolution`, `armed_forces_day`, `islamic_new_year`, `prophets_birthday`, `eid_al_fitr`, `arafat_day`, `eid_al_adha`, `sham_el_nessim`.

### الأيام التي تُعطَّل فعلًا

الجدول أعلاه هو التقويم القانوني: الأعياد الثابتة، وتواريخ الأعياد الإسلامية حسب أم القرى، والاثنين الذي يلي عيد الفصح القبطي. أما ما يُعطَّل فعليًا فقد يختلف:

- مجلس الوزراء ينقل كثيرًا من العطلات الوسطى إلى الخميس الأقرب (في 2026 نُقلت عيد الشرطة وعيد العمال ورأس السنة الهجرية وثورة 30 يونيو والمولد).
- العيدان يُمَدَّان على الويك إند (عيد الأضحى 2026 من 27 إلى 31 مايو).
- التواريخ الإسلامية تعتمد على رؤية الهلال محليًا، فقد تتقدم مصر أو تتأخر يومًا عن حساب أم القرى.

ثبّت الأيام المعلنة لكل سنة عند الحاجة:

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

المفتاح `"<مفتاح العطلة>:<السنة الميلادية>"`، والقيمة تاريخ واحد أو قائمة تواريخ. القيمة تستبدل كل التواريخ التي حسبها البرنامج لتلك العطلة في تلك السنة. تواريخ 2026 أعلاه هي المنشورة من رئاسة الجمهورية.

## توجيهات Blade

```blade
{{-- 1 رمضان 1447 --}}
@hijri($post->created_at, 'j F Y', 'ar')

{{-- اسم العطلة أو لا شيء --}}
@hijriHoliday($invoice->due_date)

{{-- بلوك شرطي --}}
@isHoliday($invoice->due_date)
    <span class="badge">عطلة رسمية</span>
@endIsHoliday
```

## التحقق

```php
use Elmenofy\HijriEgypt\Rules\HijriDate;

$request->validate([
    'birth_date' => ['required', new HijriDate()],
    'start' => ['required', new HijriDate(1440, 1450)],  // نطاق سنوات هجرية اختياري
    'end' => ['required', 'hijri_date'],                 // قاعدة نصية
]);
```

الرسائل من `hijri-egypt::validation.*` بالعربية والإنجليزية، فيكفي `app()->setLocale('ar')`.

## النطاق والدقة

- السنوات الهجرية المدعومة: 1356 إلى 1500 هـ، أي من 1937-03-14 إلى 2077-11-16 ميلاديًا. كل شهر في هذا النطاق 29 أو 30 يومًا، وكل سنة 354 أو 355 يومًا.
- جدول التحويل هو بيانات CLDR `islamic-umalqura` التي تأتي مع ICU، وهي النسخة المعتنى بها من جداول أم القرى الرسمية. والاختبارات تثبت بصمة للجدول كله حتى لا يتغير دون ملاحظة.
- الأعياد الإسلامية هي تواريخ أم القرى المحسوبة. أما التعبد فيتبع الرؤية المحلية، فقد تعلن دولة يومًا قبل أو بعد ما يعرضه الباكدج، ولهذا يوجد مفتاح `overrides`.

## الاختبارات

```bash
composer install
vendor/bin/phpunit
```

## الترخيص

MIT. انظر [LICENSE](LICENSE).

English: [README.md](README.md)
