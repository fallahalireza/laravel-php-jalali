# Migration guide

This guide maps common APIs from `morilog/jalali` and `hekmatinasser/verta` to
`fallahalireza/laravel-php-jalali`. The packages can be installed side by side; our global helper is
named `jalali_format()` (not `jalali()`) to avoid collisions.

## From `morilog/jalali`

| morilog/jalali | fallahalireza/laravel-php-jalali |
|---|---|
| `Jalalian::forge('2024-03-20')` | `JalaliDate::fromDateTime(new DateTimeImmutable('2024-03-20'))` or `JalaliDate::fromGregorian(2024, 3, 20)` |
| `Jalalian::fromCarbon($carbon)` | `JalaliDate::fromDateTime($carbon)` (date) / `JalaliDateTime::fromDateTime($carbon)` (instant) |
| `new Jalalian(1403, 1, 1)` | `JalaliDate::of(1403, 1, 1)` |
| `$j->format('%Y/%m/%d')` | `$j->format('yyyy/MM/dd')` |
| `$j->getYear()`, `getMonth()`, `getDay()` | `$j->year`, `$j->month`, `$j->day` |
| `$j->addMonths(1)` | `$j->addMonths(1)` (clamps to month end by default; pass `MonthOverflow::Overflow` for roll-over) |
| `$j->getDayOfWeek()` | `$j->weekday()` (`Weekday` enum, Saturday = 0) |
| `jdate($date)` / `jstr($date)` helpers | blade component / `jalali_format($date)` in Laravel |
| DB columns stored as Jalali strings | `JalaliDateCast` stores Gregorian `DATE` by default (`jalali.database_format = 'jalali'` for string storage) |

Key behavioural differences:

- Values are immutable: every modification returns a new object.
- Month arithmetic defaults to **clamp** (1403-06-31 + 1 month → 1403-07-30), and overflow
  must be requested explicitly.
- `diffInDays()` is signed: positive when the argument is later.
- Pattern tokens are ICU-style (`yyyy`, `MM`, `dd`, `HH`, `mm`, `ss`), not `%Y`-style.
- `yy` cannot be parsed (two-digit years are ambiguous); use `yyyy`.

## From `hekmatinasser/verta`

| verta | fallahalireza/laravel-php-jalali |
|---|---|
| `new Verta('2024-03-20 12:00:00')` | `JalaliDateTime::parse('2024-03-20 12:00:00', timezone: 'UTC')` or `JalaliDateTime::fromDateTime(...)` |
| `Verta::now()` | `JalaliDateTime::now()` (optional PSR-20 `ClockInterface`) |
| `$v->format('Y-m-d')` | `$dt->format('yyyy-MM-dd')` (or `$date->format('yyyy-MM-dd')`) |
| `$v->format('%Y-%m-%d')` | `$dt->format('yyyy-MM-dd')` |
| `$v->formatWord('d MMMM yyyy')` | `$date->toLongString()` / `format(...)` |
| `$v->addMonths(1)` | `$dt->addMonths(1)` (explicit clamp/overflow) |
| `$v->diffForHumans()` | `$dt->diffForHumans()` |
| global `jalali()` helper from `hekmatinasser/jalali` | `jalali_format()` (Laravel) / `JalaliDate` API |

Key behavioural differences:

- Timezones are explicit. `JalaliDate` is a civil date without time or timezone;
  `JalaliDateTime` always carries a timezone and keeps the exact instant across DST.
- No `Verta` mutation; everything is immutable.
- `diffForHumans()` phrases come from the locale data (`fa-IR`, `fa-AF`, `en`).

## From `fallahalireza/persian-date-laravel` (legacy, deprecated)

The earlier single-class package `fallahalireza/persian-date-laravel` is deprecated
(`abandoned` on Packagist with replacement
`fallahalireza/laravel-php-jalali`). Its API maps as follows:

| persian-date-laravel | fallahalireza/laravel-php-jalali |
|---|---|
| `Jalali::create(1403, 1, 1, 12, 30)` | `JalaliDateTime::of(1403, 1, 1, 12, 30)` or `JalaliDate::of(1403, 1, 1)` |
| `Jalali::now()` / `today()` / `tomorrow()` / `yesterday()` | `JalaliDateTime::now()` / `JalaliDate::today()`; compute tomorrow/yesterday with `->addDays(1)` / `->subDays(1)` |
| `Jalali::fromCarbon($carbon)` | `JalaliDate::fromDateTime($carbon)` (date) / `JalaliDateTime::fromDateTime($carbon)` (instant) |
| `Jalali::fromTimestamp($ts, $tz)` | `JalaliDateTime::fromTimestamp($ts, $tz)` |
| `Jalali::parse('1403/01/01')` | `JalaliDate::parse('1403/01/01')` |
| `Jalali::parse('1403-01-01 12:30')` | `JalaliDateTime::parse('1403-01-01 12:30')` |
| `Jalali::parse('2026-05-28')` (intended Gregorian) | `JalaliDate::fromGregorian(2026, 5, 28)` or `JalaliDate::fromDateTime(...)` — `parse()` is always Jalali |
| `$j->getCarbon()` / `$j->toCarbon()` | `$j->toDateTimeImmutable()` (or `JalaliDateTime::fromDateTime()` for Carbon) |
| `$j->format('Y/m/d')` | `$j->format('yyyy/MM/dd')` (ICU-style tokens, not PHP `date()` tokens) |
| `$j->formatEnglish(...)` / `formatLocalized(...)` | `$j->format($pattern, $locale, Digits::Latin)` / `Digits::Persian` |
| `$j->toDateString()` (old returned Jalali `1403/06/15`) | `$j->toJalaliString()` (`1403-06-15`); new `toDateString()` is Gregorian `YYYY-MM-DD` |
| `$j->toDateTimeString()` / `toIso8601String()` | `$j->toJalaliString()` / `$j->toGregorianIso8601()` |
| `$j->addMonths(1)` / `addYears(1)` | `$j->addMonths(1, MonthOverflow::Clamp)` / `addYears(1, MonthOverflow::Clamp)` |
| `$j->diffInDays($other)` | `$j->diffInDays($other)` (signed; for `JalaliDateTime` use `diffInCalendarDays()` for civil days) |
| `$j->diffInMonths($other)` / `diffInYears($other)` | `$j->diffInMonths($other)` / `diffInYears($other)` (complete clamped periods, signed) |
| `Jalali::setLocale('fa')` | Pass locale explicitly or configure `jalali.locale` (`fa-IR`, `fa-AF`, `en`) |
| `jalali($value)` helper | `JalaliDate` / `JalaliDateTime` API; in Laravel use `jalali_format($value)` |
| `now()->toJalali()` Carbon macro | `JalaliDateTime::fromDateTime(now())` |
| `jdate`, `jdate_after`, `jdate_before`, `jdate_after_or_equal`, `jdate_before_or_equal` validation rules | `Rule::jalaliDate()`, `Rule::jalaliDateTime()`, `Rule::jalaliFormat()` and `JalaliDateRule` / `JalaliDateTimeRule` / `JalaliFormatRule` |
| no casts / Blade / query macros / config | `JalaliDateCast`, `JalaliDateTimeCast`, `<x-jalali-date>`, `whereJalaliDate`, `whereJalaliBetween` |

Key behavioural differences when migrating:

- `parse()` does not guess Gregorian input: it always parses a Jalali date/time. Use
  `fromGregorian()`, `fromGregorianDate()`, `fromDateTime()` or `fromInstant()` for
  Gregorian conversion.
- Dates and date-times are separate types: `JalaliDate` is a civil date without time or
  timezone; `JalaliDateTime` carries both an exact instant and its zone.
- New `diffInDays()` is signed and complete-period `diffInMonths()`/`diffInYears()` count
  only full clamped months/years.
- Week numbers follow the shared spec (week 1 contains 1 Farvardin; weeks start on
  Saturday); Friday is the weekend day.
- `MonthOverflow::Overflow` is available in addition to the default `Clamp`.
- Old package-specific conveniences can be rebuilt with the new API as needed, e.g.
  `JalaliDate::of(1403, 1, 1)->until(JalaliDate::of(1403, 12, 29))` for ranges or
  `JalaliDateTime::fromDateTime(now())` in place of the Carbon macro.

## Unlearning the pitfalls

- **Month-end arithmetic:** always choose `MonthOverflow::Clamp` (default) or
  `MonthOverflow::Overflow` intentionally; both are covered by tests.
- **Timezones:** convert an instant with `fromInstant($instant, 'Asia/Tehran')` rather than
  extracting Gregorian fields by hand.
- **Validation:** use `new JalaliDateRule()` / `Rule::jalaliDate()` in Laravel; the rule
  accepts Persian/Arabic digits and normalises the input.
- **Database:** by default the casts store Gregorian values, so existing indexes and SQL
  date functions keep working. JSON serialization and Eloquent arrays expose canonical
  Jalali strings (`1403-01-01`, `1403-01-01T12:30:00+03:30`).
