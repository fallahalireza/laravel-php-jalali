# Introduction

`fallahalireza/laravel-php-jalali` brings the Jalali (Solar Hijri) calendar to PHP and
Laravel. It combines an immutable, framework-independent core with a thin, optional
Laravel layer, and shares its calendar rules, locale data and conformance vectors with the
sibling packages for Laravel Go and Laravel Rust.

## Design principles

- **Correct and explicit.** Calendar arithmetic uses Borkowski's algorithm with the
  complete leap-year table. There are no silent clamping decisions: month and year
  arithmetic take an explicit `MonthOverflow` mode (`Clamp` or `Overflow`).
- **Immutable value objects.** `JalaliDate`, `JalaliDateTime`, `GregorianDate`, `Period`
  and `DateRange` are `final readonly` classes. Every modification returns a new value.
- **Civil date vs exact instant.** `JalaliDate` is a civil date without time or timezone.
  `JalaliDateTime` stores both an exact instant and its Jalali components in an explicit
  timezone, with documented DST gap and overlap behaviour.
- **Spec driven.** The calendar table, conversion rules, formatting tokens, parsing rules
  and locale data are defined in [`spec/SPEC.md`](../spec/SPEC.md). All three language
  packages pass the same `spec/conformance/v1/` vectors.
- **No hidden date-library dependency.** Date-only operations use integer JDN arithmetic;
  Laravel, Carbon and `ext-intl` are not required to use the core types.

## Features

- Conversion between Jalali and Gregorian calendars for Jalali years **-61 through 3177**
  (3,239 years, 1,183,020 days).
- Immutable arithmetic: days, weeks, months and years, with `Clamp` / `Overflow`.
- Signed differences (`diffInDays`, `diffInMonths`, `diffInYears`, `diff()`), a signed
  `Period`, and localized human-readable differences.
- Comparison helpers: `equals`, `isBefore`, `isAfter`, `isBetween`, `min`, `max`, `clamp`.
- Inclusive date ranges and iteration with `DateRange`.
- ICU-style formatting and strict pattern parsing, plus flexible parsing of
  `YYYY-MM-DD`, `YYYY/MM/DD` and `YYYY.MM.DD` inputs.
- Localized month and weekday names for `fa-IR`, `fa-AF` (Afghan month names) and `en`.
- Latin, Persian and Arabic-Indic digit scripts with automatic input digit normalization.
- DST-aware date-times for IANA zones (including `Asia/Tehran`) and fixed offsets.
- Persian extras: word-form long dates, number-to-words and relative time phrases.
- Laravel integration: Eloquent casts, validation rules with Persian and English messages,
  a Blade `<x-jalali-date>` component, `jalali_format()` helpers, a `Jalali` facade and
  query macros.

## Requirements

- PHP 8.3, 8.4 or 8.5.
- Laravel 11, 12 or 13 components (the package requires the relevant `illuminate/*`
  packages for its Laravel layer).
- `ext-intl` is optional; it unlocks the ICU differential test and `IntlDateFormatter`
  interoperability.
- `nesbot/carbon` is optional and only needed when you pass Carbon instances around.

## The three sibling packages

| Language | Repository | Package |
|---|---|---|
| PHP / Laravel PHP | `fallahalireza/laravel-php-jalali` | `fallahalireza/laravel-php-jalali` |
| Go / Laravel Go | `fallahalireza/laravel-go-jalali` | `github.com/fallahalireza/laravel-go-jalali` |
| Rust / Laravel Rust | `fallahalireza/laravel-rust-jalali` | crate `laravel-rust-jalali` |

Next: [Installation and setup](installation-and-setup.md).
