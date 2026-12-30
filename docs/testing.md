# Testing

## Commands

```bash
composer test        # Pest test suite
composer analyse     # PHPStan level max with Larastan
composer lint        # Pint --test (code style check)
composer format      # Pint (apply code style)
composer bench       # PhpBench micro-benchmark (CLI, opcache off)
composer bench:compare  # opcache-on comparison with morilog/jalali and verta
composer bench:core     # core benchmark for PHP/Go/Rust comparison
composer vectors     # regenerate spec data and conformance vectors (maintainers)
```

## Test suite layout

| Path | Coverage |
|---|---|
| `tests/Conformance/ConformanceTest.php` | Shared spec vectors: calendar year table, conversion, arithmetic, format, parse and errors |
| `tests/Unit/CalendarTest.php` | Calendar helpers, leap years, JDN conversions, weekdays, weeks |
| `tests/Unit/JalaliDateTest.php` | Date factories, parsing, arithmetic, comparisons, differences, ranges |
| `tests/Unit/JalaliDateTimeTest.php` | Date-time factories, timezone conversion, DST gaps/overlaps, elapsed vs calendar arithmetic |
| `tests/Unit/DifferentialTest.php` | Day-by-day ICU comparison (1300–1500) and Morilog/Verta comparison (1390–1450) |
| `tests/Unit/PropertyTest.php` | Property-based invariants (round trips, arithmetic identities) |
| `tests/Unit/NumberToWordsTest.php` | Persian number-to-words |
| `tests/Laravel/LaravelIntegrationTest.php` | Casts, manager, timezone, config, translations |
| `tests/Laravel/FeaturesTest.php` | Validation rules/macros, Blade component, helpers, facade, query macros |
| `tests/ArchTest.php` | Architecture rules (strict types, package conventions) |

Last recorded run on PHP 8.5.4: **171 tests passed, 34,531 assertions**. Dependencies
include `ext-intl` for the ICU differential test; when the extension is missing that test
is skipped.

## CI matrix

GitHub Actions runs:

- `composer test` on PHP 8.3, 8.4 and 8.5 (with `intl`, `mbstring`, `sqlite3`, `pdo_sqlite`).
- `composer test` on PHP 8.4 with Laravel 11 (`^11.0` + Testbench `^9.0`), Laravel 12
  (`^12.0` + Testbench `^10.0`) and Laravel 13 (`^13.0` + Testbench `^11.0`).
- `composer analyse` (PHPStan max with Larastan) on PHP 8.5.
- Pint code-style checks.

## Static analysis and style

`phpstan.neon.dist` enables Larastan/PHPStan level max. `pint.json` configures Laravel
Pint. Both must pass before a release; run `composer analyse` and `composer lint`.

## Benchmarks and verification reports

Benchmarks are not part of the test suite. See [Benchmarks](benchmarks.md) for methodology
and results, and [Correctness](correctness.md) for the shared conformance totals and the
extended external verification run.
