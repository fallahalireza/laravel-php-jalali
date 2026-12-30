# alirezafallah/laravel-php-jalali

A modern, immutable, spec-driven **Jalali (Solar Hijri)** date library for PHP 8.3+ with
complete Laravel 11–13 integration — plus a language-agnostic specification, shared
conformance vectors, and independent Go and Rust sibling packages (PHP, Go and Rust all
pass the same vectors).

<p dir="rtl"><a href="README.fa.md">مستندات فارسی</a></p>

## Highlights

- **Correct by construction:** Borkowski algorithm with the leap-year break table; exact for
  Jalali years **-61 … 3177** (3,239 years, 1,183,020 days). All three language packages
  pass the shared 15,193 conformance vectors and a full-range round trip. Verified against
  `jalaali-js` for all 3,239 years (0 mismatches) and day-by-day against
  `morilog/jalali` and `hekmatinasser/verta` for 166,550 days (0 mismatches). ICU's
  Persian calendar agrees for 454 of 456 years; the two historical leap-placement
  differences (1503 and 1602) are documented in [docs/correctness.md](docs/correctness.md).
- **Immutable value objects:** `JalaliDate`, `JalaliDateTime`, `GregorianDate`, `Period`,
  `DateRange`, strict types, enums and native exceptions.
- **No Carbon or `DateTime` dependency in the core:** date-only operations use pure integer
  JDN arithmetic; the package requires the Illuminate 11–13 components for its Laravel
  layer, while Carbon and `ext-intl` remain optional.
- **Explicit calendar semantics:** `addMonths()` / `addYears()` take a `MonthOverflow`
  mode (`Clamp` or `Overflow`); `startOfWeek()` defaults to Saturday; every diff is signed
  and documented.
- **Correct timezone model:** civil date vs. exact instant; DST gaps shift forward, overlaps
  keep the exact instant, comparisons are instant-based.
- **Rich formatting & parsing:** ICU-style patterns, localized month/weekday names,
  Persian/Arabic/Latin digits, quoted literals, strict pattern parsing and input
  normalization. Locales: `fa-IR`, `fa-AF` (Afghan month names), `en`.
- **Persian extras:** word-form dates (`بیست و یکم فروردین هزار و چهارصد و سه`), Persian
  number-to-words and relative time (`۲ روز پیش`).
- **Laravel integration:** Eloquent casts, validation rules with Persian/English messages,
  a Blade `<x-jalali-date>` component, `jalali_format()` helpers, facade, query macros and
  config.
- **Proven quality:** PHPStan level max (Larastan), Laravel Pint, Pest, ICU/competitor
  differential tests, shared conformance suite, architecture tests and benchmarks.

## Requirements

- PHP `^8.3` (tested on 8.3, 8.4, 8.5)
- Laravel 11, 12 or 13 components (`illuminate/contracts`, `database`, `support`,
  `validation`, `view`: `^11|^12|^13`)
- Optional: `ext-intl` (ICU differential test and `IntlDateFormatter` interop),
  `nesbot/carbon` (Carbon interoperability)

## Installation

```bash
composer require alirezafallah/laravel-php-jalali
```

Until the package is published on Packagist, use a path repository in your project:

```json
{
    "repositories": [
        { "type": "path", "url": "/srv/dev/packages/alirezafallah/laravel-php-jalali" }
    ],
    "require": {
        "alirezafallah/laravel-php-jalali": "*@dev"
    }
}
```

## Core usage

```php
use Alirezafallah\Jalali\JalaliDate;
use Alirezafallah\Jalali\JalaliDateTime;
use Alirezafallah\Jalali\MonthOverflow;
use Alirezafallah\Jalali\Digits;

// Creating values
$date = JalaliDate::of(1403, 1, 1);                 // 1403-01-01
$date = JalaliDate::fromGregorian(2024, 3, 20);     // same date
$date = JalaliDate::fromDateTime(Carbon::now());    // date in Carbon's timezone
$date = JalaliDate::fromInstant($utcInstant, 'Asia/Tehran');
$date = JalaliDate::today();                        // supports PSR-20 ClockInterface
$date = JalaliDate::parse('۱۴۰۳/۰۱/۰۱');            // flexible + digit normalization
$date = JalaliDate::fromFormat('چهارشنبه ۱ فروردین ۱۴۰۳', 'EEEE d MMMM yyyy', 'fa-IR');

// Converting
$date->toGregorian()->toDateString();               // "2024-03-20"
$date->toDateTimeImmutable('Asia/Tehran');          // 2024-03-20 00:00:00 +03:30
$date->toJalaliString();                            // "1403-01-01"
(string) $date;                                     // "1403-01-01"

// Calendar info
$date->isLeapYear();                                // true
$date->daysInMonth();                               // 31
$date->weekday();                                   // Weekday::Wednesday
$date->dayOfYear();                                 // 1
$date->weekOfYear();                                // 1 (weeks start on Saturday)

// Formatting
$date->format('yyyy/MM/dd');                        // "1403/01/01"
$date->format('EEEE d MMMM yyyy', 'fa-IR', 'persian'); // "چهارشنبه ۱ فروردین ۱۴۰۳"
$date->format('EEEE d MMMM yyyy', 'fa-AF', 'persian'); // "چهارشنبه ۱ حمل ۱۴۰۳"
$date->toPersianString();                           // "۱۴۰۳/۰۱/۰۱"
$date->toLongString();                              // "یکم فروردین هزار و چهارصد و سه"

// Arithmetic (immutable, explicit overflow mode)
JalaliDate::of(1403, 6, 31)->addMonths(1)->toJalaliString();                       // "1403-07-30" (Clamp)
JalaliDate::of(1403, 6, 31)->addMonths(1, MonthOverflow::Overflow)->toJalaliString(); // "1403-08-01"
JalaliDate::of(1403, 12, 30)->addYears(1)->toJalaliString();                       // "1404-12-29"
JalaliDate::of(1403, 1, 1)->startOfWeek()->toJalaliString();                       // "1402-12-26"

// Differences (signed: positive when the other value is later)
$a = JalaliDate::of(1403, 1, 1);
$b = JalaliDate::of(1403, 1, 11);
$a->diffInDays($b);                                 // 10
$a->diffInMonths(JalaliDate::of(1403, 2, 1));       // 1
$a->diff($b);                                       // Period(0y 0m 10d)
$a->diffForHumans($b);                              // "۱ هفته پیش"
$a->diffForHumans($b, 'en', true);                  // "1 week"

// Iteration
foreach (JalaliDate::of(1403, 12, 29)->until(JalaliDate::of(1404, 1, 2)) as $day) {
    echo $day;                                      // 1403-12-29, 1403-12-30, 1404-01-01, 1404-01-02
}
```

### Date-times and timezones

```php
use Alirezafallah\Jalali\JalaliDateTime;

$dt = JalaliDateTime::of(1403, 1, 1, 12, 30, 45, 123456, 'Asia/Tehran');
$dt->toJalaliString();                               // "1403-01-01T12:30:45.123456+03:30"
$dt->timestamp();                                    // Unix timestamp of the exact instant
$dt->toDateTimeImmutable()->format(DATE_ATOM);       // "2024-03-20T12:30:45+03:30"
$dt->withTimezone('UTC')->toJalaliString();          // "1403-01-01T09:00:45.123456+00:00"

$parsed = JalaliDateTime::parse('1403-01-01T12:30:45+03:30');
$parsed->equals($dt);                                // true (instant comparison)

// Civil arithmetic preserves wall-clock time; elapsed arithmetic works on the instant
$beforeDst = JalaliDateTime::of(1400, 1, 1, 23, 30, 0, 0, 'Asia/Tehran');
$beforeDst->addHours(1)->toJalaliString();           // "1400-01-02T01:30:00+04:30" (DST jump)
$beforeDst->addDays(1)->toJalaliString();            // "1400-01-02T23:30:00+04:30"

// Non-existent local times in a DST gap are shifted forward (compatible disambiguation)
JalaliDateTime::of(1400, 1, 2, 0, 30, 0, 0, 'Asia/Tehran')->hour; // 1
```

### Number to Persian words

```php
use Alirezafallah\Jalali\Formatting\PersianNumberToWords;

PersianNumberToWords::convert(1403);        // "هزار و چهارصد و سه"
PersianNumberToWords::convert(1403, true);  // "هزار و چهارصد و سوم"
PersianNumberToWords::convert(21, true);    // "بیست و یکم"
```

## Laravel integration

The Laravel layer is auto-discovered. Publish the config and translations if needed:

```bash
php artisan vendor:publish --tag=jalali-config
php artisan vendor:publish --tag=jalali-lang
```

```php
// config/jalali.php
return [
    'timezone' => 'Asia/Tehran',
    'locale' => 'fa-IR',
    'digits' => 'latin',          // "latin" | "persian" | "arabic"
    'week_start' => 'saturday',
    'database_format' => 'gregorian', // "gregorian" (recommended) | "jalali"
];
```

### Eloquent casts

```php
use Alirezafallah\Jalali\Laravel\Casts\JalaliDateCast;
use Alirezafallah\Jalali\Laravel\Casts\JalaliDateTimeCast;

final class Post extends Model
{
    protected function casts(): array
    {
        return [
            'publish_date' => JalaliDateCast::class,
            'published_at' => JalaliDateTimeCast::class,
        ];
    }
}

$post->publish_date = JalaliDate::of(1403, 1, 1);       // stored as Gregorian "2024-03-20"
$post->published_at = JalaliDateTime::of(1403, 1, 1, 12, 30, 0, 0, 'Asia/Tehran');
$post->refresh()->publish_date;                         // JalaliDate(1403, 1, 1)
$post->toArray()['publish_date'];                       // "1403-01-01"
```

With `database_format => 'jalali'`, values are stored as `1403-01-01` and
`1403-01-01 12:30:00` instead. Gregorian storage is recommended because it is index-friendly
and compatible with SQL date functions.

### Validation

```php
use Alirezafallah\Jalali\Laravel\Validation\JalaliDateRule;
use Alirezafallah\Jalali\Laravel\Validation\JalaliDateTimeRule;
use Alirezafallah\Jalali\Laravel\Validation\JalaliFormatRule;
use Illuminate\Validation\Rule;

$request->validate([
    'birth_date' => ['required', new JalaliDateRule()],          // or Rule::jalaliDate()
    'meeting_at' => ['required', Rule::jalaliDateTime()],
    'exact_date' => ['required', Rule::jalaliFormat('yyyy/MM/dd')],
]);
```

Messages are localized (Persian and English) and support `:attribute` / `:format`.

### Blade component

```blade
<x-jalali-date :value="$post->publish_date" />
{{-- <time datetime="2024-03-20">1403/01/01</time> --}}

<x-jalali-date :value="$post->published_at" format="EEEE d MMMM yyyy" digits="persian" class="text-sm" />
{{-- <time class="text-sm" datetime="2024-03-20T12:30:00+03:30">چهارشنبه ۱ فروردین ۱۴۰۳</time> --}}
```

### Helper, facade and query macros

```php
use Alirezafallah\Jalali\Laravel\Facades\Jalali;

jalali_format($post->publish_date);                       // "1403/01/01"
jalali_format($post->published_at, 'yyyy/MM/dd HH:mm');   // "1403/01/01 12:30"
jalali_today();                                           // JalaliDate
jalali_now();                                             // JalaliDateTime

Jalali::now();
Jalali::parseDate('1403/01/01');
Jalali::isLeapYear(1403);

// Query macros convert Jalali bounds to Gregorian before querying
Post::whereJalaliDate('publish_date', '1403/01/01')->get();
Post::whereJalaliBetween('publish_date', '1403-01-01', '1403-01-31')->get();
Post::whereJalaliBetween('publish_date', '1403-01-01', '1403-01-31', inclusive: false)->get();
```

> The helper is intentionally named `jalali_format()` (not `jalali()`) to avoid clashing
> with global helpers defined by other Jalali packages.

## Locales and digit scripts

| Locale | Months | Digits | Notes |
|---|---|---|---|
| `fa-IR` | فروردین … اسفند | Persian by default in locale data | Iranian Solar Hijri |
| `fa-AF` | حمل … حوت | Persian | Afghan month names |
| `en` | Farvardin … Esfand | Latin | Transliterated names |

`Digits::Latin`, `Digits::Persian`, `Digits::ArabicIndic` control output digits;
`Digits::normalize()` converts Persian/Arabic digits to ASCII. Formatting defaults to
Latin digits unless you pass a digit style or configure `jalali.digits`.

## Why another Jalali package?

| | This package | morilog/jalali | hekmatinasser/verta |
|---|---|---|---|
| Supported range (verified) | -61 … 3177 (3,239 years) | 33-year cycle | Carbon-based |
| Immutable value objects | ✅ | ❌ | ❌ |
| Explicit month overflow mode | ✅ Clamp / Overflow | ❌ | ❌ |
| Civil date vs exact instant | ✅ | ❌ | ❌ |
| DST gap/overlap handling | ✅ | ❌ | ❌ |
| Afghan month names (`fa-AF`) | ✅ | ❌ | ❌ |
| Laravel casts, rules, Blade, scopes | ✅ built-in | partial | partial |
| Framework-independent core | ✅ | ❌ | ❌ |
| Shared cross-language spec + vectors | ✅ | ❌ | ❌ |
| ICU + competitor differential tests | ✅ | N/A | N/A |
| Import collision of `jalali()` helper | avoided (`jalali_format`) | defines `jdate`/`jstr` | defines `jalali()` |

See [docs/benchmarks.md](docs/benchmarks.md) for measured numbers and methodology. In a
representative production-like PHP-FPM run (opcache on, JIT off), the core operations were
**1.9x to 18.7x faster than Verta** and **3.8x to 134x faster than Morilog** (timings vary
between runs); the bundled benchmark hashes all outputs across libraries to keep the
comparison equivalent.

## Cross-language packages (PHP / Go / Rust)

The calendar rules, formats, parsing rules, locale data and conformance vectors are defined
independently of PHP in [`spec/SPEC.md`](spec/SPEC.md). The same Jalali package exists as
three independent Laravel packages that all pass the shared `spec/conformance/v1/` vectors:

- **PHP / Laravel PHP** — `alirezafallah/laravel-php-jalali` (this repository).
- **Go / Laravel Go** — `alirezafallah/laravel-go-jalali`
  (`github.com/alirezafallah/laravel-go-jalali`).
- **Rust / Laravel Rust** — `alirezafallah/laravel-rust-jalali`
  (crate `laravel-rust-jalali`).

See [spec/SPEC.md](spec/SPEC.md) for the normative rules and
`spec/data/calendar.json` for the full year table.

## Quality & development

```bash
composer test        # Pest: unit, property, differential, conformance and Laravel tests
composer analyse     # PHPStan level max (Larastan)
composer lint        # Pint --test
composer format      # Pint
composer bench       # PHPBench comparison with morilog/jalali and verta
composer vectors     # Regenerate spec data and conformance vectors (maintainers)
```

The PHP test-suite contains 171+ tests / 34,500+ assertions and runs on PHP 8.3, 8.4 and
8.5 (Laravel 11–13 matrix in CI).

## Documentation

- [فارسی](README.fa.md)
- [Documentation index](docs/README.md)
- [Introduction](docs/introduction.md)
- [Installation and setup](docs/installation-and-setup.md)
- [Usage](docs/usage.md)
- [Laravel integration](docs/laravel-integration.md)
- [Formatting and parsing](docs/formatting-and-parsing.md)
- [Arithmetic and timezones](docs/arithmetic-and-timezones.md)
- [Correctness](docs/correctness.md)
- [Benchmarks](docs/benchmarks.md)
- [API reference](docs/api-reference.md)
- [Migration guide](docs/migration.md)
- [Specification](spec/SPEC.md)
- [Changelog](CHANGELOG.md)

## License

MIT © Alireza Fallah
