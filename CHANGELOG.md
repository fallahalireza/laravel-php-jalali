# Changelog

All notable changes to this project will be documented in this file.

The format is based on [Keep a Changelog](https://keepachangelog.com/en/1.1.0/) and this
project adheres to [Semantic Versioning](https://semver.org/spec/v2.0.0.html).

## [0.1.0] - 2026-12-30

### Added

- Framework-agnostic core (`Alirezafallah\Jalali`):
  - Borkowski Solar Hijri calendar engine exact for years -61..3177 (`SolarHijri`).
  - Immutable `JalaliDate`, `JalaliDateTime`, `GregorianDate`, `Period`, `DateRange`.
  - Enums `Month`, `Weekday`, `MonthOverflow`, `Digits`.
  - Explicit month/year arithmetic with `Clamp` and `Overflow` modes.
  - Signed `diffInDays`, `diffInMonths`, `diffInYears`, `diff()` period decomposition.
  - Timezone-aware date-times that preserve exact instants across DST transitions.
  - ICU-style formatter and strict/flexible parser with Persian/Arabic digit
    normalisation, quoted literals, localized month/weekday names, weekday validation and
    timezone offsets.
  - Locales `fa-IR`, `fa-AF`, `en` loaded from shared JSON data.
  - Persian number-to-words and relative human-readable differences.
- Optional Laravel 11–13 integration:
  - `JalaliDateCast` and `JalaliDateTimeCast` (Gregorian storage by default, optional
    Jalali string storage).
  - Validation rules `JalaliDateRule`, `JalaliDateTimeRule`, `JalaliFormatRule` and
    `Rule::jalaliDate()` / `jalaliDateTime()` / `jalaliFormat()` macros with fa/en messages.
  - `<x-jalali-date>` Blade component with a machine-readable Gregorian `datetime`
    attribute.
  - `jalali_format()`, `jalali_today()`, `jalali_now()` helpers, `Jalali` facade and
    `JalaliManager`.
  - Query macros `whereJalaliDate` and `whereJalaliBetween` for Eloquent and the query
    builder.
- Shared language-agnostic specification (`spec/SPEC.md`), year table
  (`spec/data/calendar.json`), locale data and conformance vectors in
  `spec/conformance/v1/`.
- Test-suite: unit, property-based, differential (ICU `IntlCalendar`, `morilog/jalali`,
  `hekmatinasser/verta`), conformance and Laravel integration tests.
- Go port (`go/`): dependency-free Level 1 implementation with embedded locales and the
  same conformance vectors; tests also cover Tehran DST and the full-range round-trip.
- Rust port (`rust/`, crate `shamsi`): Level 1 implementation using `chrono`/`chrono-tz`
  with the same conformance vectors, DST tests and full-range round-trip.
- Tooling: PHPStan level max (Larastan), Laravel Pint, PHPBench comparison benchmark,
  vector generator, Rust locale generator, GitHub Actions CI matrix (PHP, Laravel, Go, Rust).
