# Formatting and parsing

The formatter and parser follow the shared specification in
[`spec/SPEC.md`](../spec/SPEC.md). Patterns are ICU-style and are identical across the
PHP, Go and Rust packages.

## Pattern tokens

| Token | Meaning | Example (`1403-01-01`, Wednesday) |
|---|---|---|
| `y` | Year, no padding | `1403` |
| `yy` | Last two digits, zero-padded (format only) | `03` |
| `yyyy` | Year zero-padded to 4 (negative years: `-` + 4 digits) | `1403` |
| `M` / `MM` | Month number, unpadded / 2-digit | `1` / `01` |
| `MMM` / `MMMM` | Month short / full name from the locale | `فروردین` / `فروردین` (fa-IR data) |
| `d` / `dd` | Day of month, unpadded / 2-digit | `1` / `01` |
| `E` / `EEE` / `EEEE` | Weekday narrow / short / full name | `چ` / `چهارشنبه` / `چهارشنبه` |
| `H` / `HH` | Hour 0–23, unpadded / 2-digit | `0` / `00` |
| `h` / `hh` | Hour 1–12, unpadded / 2-digit | `12` / `12` |
| `m` / `mm` | Minute, unpadded / 2-digit | `5` / `05` |
| `s` / `ss` | Second, unpadded / 2-digit | `9` / `09` |
| `S` … `SSSSSS` | Fractional seconds (1–6 digits from the microsecond value) | `123` for `123456` |
| `a` | Locale AM/PM marker | `ق.ظ` / `ب.ظ` in `fa-IR`, `AM` / `PM` in `en` |
| `z` | Timezone abbreviation (format only) | `+0330` / `UTC` depending on platform |
| `Z` | Offset with colon | `+03:30`, `+00:00` |
| `X` | Offset without colon, or `Z` for zero | `+0330`, `Z` |

Rules:

- Literal text is passed through; quote literal letters with single quotes, e.g.
  `'Year' yyyy`. Inside quotes, `''` produces a literal apostrophe.
- A maximal run of ASCII letters is split into supported tokens using longest match.
  Unknown tokens and repeated invalid runs such as `yyyyy` or `sss` throw
  `InvalidPatternException`.
- Date-only formatting (`JalaliDate::format`) rejects time tokens (`H`, `HH`, `h`, `hh`,
  `m`, `mm`, `s`, `ss`, `S…`, `a`, `z`, `Z`, `X`) with `InvalidPatternException`.
- Numeric tokens are converted to the requested digit script. Literal text and localized
  names are never converted.

### Format examples

```php
use Alirezafallah\Jalali\{JalaliDate, JalaliDateTime};

$date = JalaliDate::of(1403, 1, 1);

$date->format();                                        // "1403/01/01" (default pattern)
$date->format('yyyy/MM/dd');                            // "1403/01/01"
$date->format('yyyy/MM/dd', 'fa-IR', 'persian');        // "۱۴۰۳/۰۱/۰۱"
$date->format('yyyy/MM/dd', 'fa-IR', 'arabic');         // "١٤٠٣/٠١/٠١"
$date->format('EEEE d MMMM yyyy', 'fa-IR', 'persian');  // "چهارشنبه ۱ فروردین ۱۴۰۳"
$date->format('EEEE d MMMM yyyy', 'fa-AF', 'persian');  // "چهارشنبه ۱ حمل ۱۴۰۳"
$date->format("'Year' yyyy");                           // "Year 1403"
$date->toPersianString();                               // "۱۴۰۳/۰۱/۰۱"
$date->toPersianString('yyyy-MM-dd');                   // "۱۴۰۳-۰۱-۰۱"

$dt = JalaliDateTime::of(1403, 1, 1, 13, 5, 9, 123456, 'Asia/Tehran');
$dt->format();                                          // "1403/01/01 13:05:09" (default)
$dt->format('yyyy/MM/dd HH:mm:ss.SSS');                 // "1403/01/01 13:05:09.123"
$dt->format('hh:mm a Z');                               // "01:05 ب.ظ +03:30"
$dt->format('yyyy-MM-dd\'T\'HH:mm:ssX');               // "1403-01-01T13:05:09+0330"
$dt->format('yyyy-MM-dd HH:mm', 'en', 'latin');         // "1403-01-01 13:05"
```

`format()` signature:

```php
JalaliDate::format(string $pattern = 'yyyy/MM/dd', Locale|string|null $locale = null, Digits|string|null $digits = null): string
JalaliDateTime::format(string $pattern = 'yyyy/MM/dd HH:mm:ss', Locale|string|null $locale = null, Digits|string|null $digits = null): string
```

Omitting locale or digits uses `fa-IR` and `latin` inside the core API. The Laravel layer
passes the configured `jalali.locale` and `jalali.digits` instead.

## Locales

| Code | Month names | Default locale digits | Notes |
|---|---|---|---|
| `fa-IR` | فروردین … اسفند | Persian | Iranian Solar Hijri |
| `fa-AF` | حمل … حوت | Persian | Afghan month names |
| `en` | Farvardin … Esfand | Latin | Transliterated names |

Aliases accepted by `Locales::get()` and `Locales::byCode()`: `fa`, `fa_IR` → `fa-IR`;
`fa_AF` → `fa-AF`; `en_US`, `en_GB`, `en` → `en`. Unknown codes throw
`InvalidLocaleException`.

```php
use Alirezafallah\Jalali\{Locales, Locale, Weekday};

$locale = Locales::get('fa-AF');          // or Locales::faAF()
$locale->code;                            // "fa-AF"
$locale->isRtl();                         // true
$locale->monthName(1);                    // "حمل"
$locale->monthShortName(1);
$locale->weekdayName(Weekday::Wednesday);
$locale->monthByName('حمل');              // Month::Farvardin
$locale->weekdayByName('چهارشنبه');        // Weekday::Wednesday
Locales::codes();                         // ['fa-IR', 'fa-AF', 'en']
```

## Digit scripts

`Digits` is a backed enum: `Digits::Latin` (`latin`), `Digits::Persian` (`persian`) and
`Digits::ArabicIndic` (`arabic`).

```php
use Alirezafallah\Jalali\Digits;

Digits::Latin->char(5);                   // "5"
Digits::Persian->convert('1403');         // "۱۴۰۳"
Digits::normalize('۱۴۰۳ ١٤٠٣');           // "1403 1403" (Persian + Arabic to ASCII)
Digits::resolve('persian');               // Digits::Persian
```

`Digits::convert()` converts from Latin by default; pass a source script to convert
between scripts. Formatting defaults to Latin digits unless you pass a digit style.

## Flexible parsing

Without a pattern, `JalaliDate::parse()` accepts `YYYY-MM-DD`, `YYYY/MM/DD` and
`YYYY.MM.DD` with 1–4 year digits, 1–2 month digits and 1–2 day digits. Surrounding
whitespace is trimmed and Persian/Arabic digits are normalised before matching.

`JalaliDateTime::parse()` accepts the date above, optionally followed by whitespace or `T`
and a time:

```text
YYYY-MM-DD[ T]HH:MM[:SS[.f{1,6}]][ AM|PM|ق.ظ|ب.ظ][Z|±HH:MM|±HHMM]
```

- Minutes require exactly two digits in flexible date-time input.
- Without an AM/PM marker, the hour is 24-hour (0–23). With a 12-hour marker the value
  must be 1–12.
- Without a timezone offset, the supplied default timezone is used; `JalaliDateTime::parse`
  defaults to `Asia/Tehran`.

```php
use Alirezafallah\Jalali\JalaliDateTime;

JalaliDateTime::parse('1403-01-01 12:30')->toJalaliString();          // 1403-01-01T12:30:00+03:30
JalaliDateTime::parse('۱۴۰۳/۰۱/۰۱ ۱۲:۳۰')->toJalaliString();          // 1403-01-01T12:30:00+03:30
JalaliDateTime::parse('1403-01-01T12:30:45+03:30');
JalaliDateTime::parse('1403-01-01 12:30', timezone: 'UTC');
JalaliDateTime::parse('1403-01-01 12:30', timezone: 'Asia/Kabul');
```

## Pattern parsing

Pass a pattern to use strict parsing:

```php
use Alirezafallah\Jalali\{JalaliDate, JalaliDateTime};

JalaliDate::parse('1403/01/01', 'yyyy/MM/dd');
JalaliDate::fromFormat('چهارشنبه ۱ فروردین ۱۴۰۳', 'EEEE d MMMM yyyy', 'fa-IR');
JalaliDateTime::fromFormat('۱۴۰۳/۰۱/۰۱ ۱۲:۳۰', 'yyyy/MM/dd HH:mm');
JalaliDateTime::parse('1403-01-01T12:30:45+03:30', 'yyyy-MM-dd\'T\'HH:mm:ssZ');
```

Pattern parsing rules:

- `yy` and `z` are format-only; using them for parsing throws `InvalidPatternException`.
- A pattern must contain exactly one year, one month and one day token. Duplicate fields,
  missing date fields, `h`/`hh` without `a`, or `a` without `h`/`hh` throw
  `InvalidPatternException`.
- `y` matches 1–4 digits and `yyyy` exactly 4 digits. `M`, `d`, `H`, `h`, `m`, `s` match
  1–2 digits; doubled tokens (`MM`, `dd`, `HH`, `hh`, `mm`, `ss`) require exactly 2.
- `S` … `SSSSSS` require the token's exact number of digits and are right-padded to
  microseconds.
- `MMM`/`MMMM` match localized short/full month names; `E`/`EEE`/`EEEE` match
  narrow/short/full weekday names and validate the weekday against the parsed date.
- `a` accepts the locale markers or `AM`/`PM`; `Z` accepts `Z` or `±HH:MM`; `X` accepts
  `Z`, `±HHMM` or `±HH:MM`.
- Input normalisation also converts Arabic `ي`, `ك` and `ى` to Persian forms, removes
  tatweel and ZWNJ, and compares localized names case-insensitively without whitespace
  sensitivity.
- Out-of-range times, invalid dates, weekday mismatches and unsupported years throw
  `ParseException` or `UnsupportedYearException`.

## Canonical serialisation

| Value | Canonical string | JSON |
|---|---|---|
| `JalaliDate` | `YYYY-MM-DD` (negative years: `-0061-01-01`) | `"1403-01-01"` |
| `GregorianDate` | `YYYY-MM-DD` | `"2024-03-20"` |
| `JalaliDateTime` | `YYYY-MM-DDTHH:MM:SS[.ffffff]±HH:MM` (microseconds only when non-zero, `+00:00` never `Z`) | `"1403-01-01T12:30:45+03:30"` |
| `JalaliDateTime::toGregorianIso8601()` | RFC 3339 / ISO 8601 with offset | — |
| `Period` | `"0y 0m 10d"` | `{"years":0,"months":0,"days":10}` |

## Errors

All core exceptions implement `Alirezafallah\Jalali\Exceptions\JalaliException`:

| Exception | Raised when |
|---|---|
| `InvalidDateException` | Invalid Jalali/Gregorian components or out-of-range time |
| `UnsupportedYearException` | Jalali year outside `-61..3177` or JDN outside the supported range |
| `ParseException` | Input cannot be parsed or represents an invalid date/time |
| `InvalidPatternException` | Malformed/unsupported pattern or token used for parsing incorrectly |
| `InvalidLocaleException` | Unknown locale code |

`JalaliDate::tryParse()` and `JalaliDateTime::tryParse()` return `null` instead of throwing
any `JalaliException`.
