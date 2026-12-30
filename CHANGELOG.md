# Changelog

All notable changes to this project will be documented in this file.

The format is based on [Keep a Changelog](https://keepachangelog.com/en/1.1.0/) and this
project adheres to [Semantic Versioning](https://semver.org/spec/v2.0.0.html).

## [0.1.0] - 2026-12-30

### Added

- Framework-independent core (`Alirezafallah\Jalali`):
  - Borkowski Solar Hijri calendar engine exact for Jalali years -61..3177
    (`SolarHijri`).
  - Immutable `JalaliDate`, `JalaliDateTime`, `GregorianDate`, `Period` and `DateRange`.
  - Enums `Month`, `Weekday`, `MonthOverflow` and `Digits`.
  - Explicit month/year arithmetic with `Clamp` and `Overflow` modes.
  - Signed `diffInDays`, `diffInMonths`, `diffInYears`, `diff()` period decomposition and
    localized `diffForHumans()`.
  - Timezone-aware date-times that preserve exact instants across DST transitions, with
    documented gap and overlap handling.
  - ICU-style formatter and strict/flexible parser with Persian/Arabic digit
    normalisation, quoted literals, localized month/weekday names, weekday validation and
    timezone offsets.
  - Locales `fa-IR`, `fa-AF` and `en` loaded from shared JSON data.
  - Persian number-to-words and word-form long dates.
- Laravel 11–13 integration:
  - `JalaliDateCast` and `JalaliDateTimeCast` (Gregorian storage by default, optional
    Jalali string storage).
  - Validation rules `JalaliDateRule`, `JalaliDateTimeRule`, `JalaliFormatRule` and
    `Rule::jalaliDate()` / `jalaliDateTime()` / `jalaliFormat()` macros with fa/en
    messages.
  - `<x-jalali-date>` Blade component with a machine-readable Gregorian `datetime`
    attribute.
  - `jalali_format()`, `jalali_today()`, `jalali_now()` helpers, `Jalali` facade and
    `JalaliManager`.
  - Query macros `whereJalaliDate` and `whereJalaliBetween` for Eloquent and the query
    builder.
- Shared language-agnostic specification (`spec/SPEC.md`), year table
  (`spec/data/calendar.json`), locale data and conformance vectors in
  `spec/conformance/v1/`.
- Test suite: 171 tests / 34,531 assertions covering unit, property-based, differential
  (ICU, `morilog/jalali`, `hekmatinasser/verta`), conformance, architecture and Laravel
  integration tests.
- Benchmark harnesses and report: `benchmarks/ConversionBench.php` (PhpBench),
  `benchmarks/compare-libraries.php` (opcache-on comparison with Morilog and Verta) and
  `benchmarks/bench-core.php` (PHP/Go/Rust comparison).
- Tooling: PHPStan level max (Larastan), Laravel Pint, vector generator, and GitHub
  Actions CI for PHP 8.3–8.5 and Laravel 11–13.
