# laravel-php-jalali documentation

`fallahalireza/laravel-php-jalali` is a modern, immutable Jalali (Solar Hijri) calendar
library for PHP 8.3+ with first-class Laravel 11–13 integration and a
language-agnostic specification.

## Guides

| Guide | What it covers |
|---|---|
| [Introduction](introduction.md) | Design goals, features and supported calendar range |
| [Installation and setup](installation-and-setup.md) | Requirements, Composer install, Laravel discovery and configuration |
| [Usage](usage.md) | Creating, converting, comparing, iterating and serialising dates and date-times |
| [Laravel integration](laravel-integration.md) | Casts, validation rules, Blade component, helpers, facade and query macros |
| [Formatting and parsing](formatting-and-parsing.md) | Pattern tokens, locales, digit scripts, input normalisation and error handling |
| [Arithmetic and timezones](arithmetic-and-timezones.md) | Month/year overflow modes, signed differences and DST semantics |
| [Correctness](correctness.md) | Shared conformance suite, external cross-validation and supported range |
| [Benchmarks](benchmarks.md) | Measured performance against other PHP libraries and the Go/Rust siblings |
| [API reference](api-reference.md) | Public classes, methods, enums, exceptions and configuration keys |
| [Migration guide](migration.md) | Moving from `morilog/jalali` or `hekmatinasser/verta` |
| [Testing](testing.md) | Running and understanding the test suite and static analysis |
| [Releasing](releasing.md) | Release checklist for maintainers |
| [Support us](support-us.md) | How to support the project |
| [Changelog](changelog.md) | Release history |

The normative calendar rules, token definitions and conformance vectors live in
[`spec/SPEC.md`](../spec/SPEC.md).

Persian readers can start with [README.fa.md](../README.fa.md).
