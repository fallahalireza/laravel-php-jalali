# Correctness

Correctness is the primary design goal of this package. The calendar rules are defined
normatively in [`spec/SPEC.md`](../spec/SPEC.md), implemented identically in PHP, Go and
Rust, and checked against independent implementations.

## Supported range and calendar table

- Supported Jalali years: **-61 through 3177 inclusive**.
- **3,239 years** and **1,183,020 days** in total.
- Every year's leap status, Nowruz Gregorian date and day count is stored in
  `spec/data/calendar.json` and reproduced by Borkowski's algorithm with the break years
  listed in the specification.
- Dates outside the range are never silently clamped: operations fail with
  `UnsupportedYearException` (or the equivalent error in other languages).
- Months 1–6 have 31 days, months 7–11 have 30 days and month 12 has 30 days in leap years
  and 29 otherwise.

## Shared conformance vectors

The same JSON vectors under `spec/conformance/v1/` are executed by all three packages:

| Suite | Vectors |
|---|---:|
| Calendar year table | 3,239 years |
| Conversion (Gregorian/Jalali/JDN/weekday) | 8,295 |
| Arithmetic (addDays, addMonths, addYears, boundaries, calendar info, diffs) | 3,132 |
| Format | 462 |
| Parse | 49 |
| Errors | 16 |
| **Total** | **15,193** |

In this PHP package the vectors run in `tests/Conformance/ConformanceTest.php`.
The Go module runs `conformance_test.go` and the Rust crate runs
`tests/conformance.rs`; all pass. Each package also passes a **full-range round-trip test
over all 1,183,020 days** and Tehran DST transition checks.

## Automated test suite

```bash
composer test      # Pest
composer analyse   # PHPStan level max (Larastan)
composer lint      # Pint --test
```

- **171 tests / 34,531 assertions** on PHP 8.5.4 (last recorded run).
- Unit tests for the calendar, `JalaliDate`, `JalaliDateTime`, number-to-words and
  property-based invariants.
- Conformance tests for every vector file.
- Differential tests:
  - every day from **1300 to 1500** against ICU's Persian calendar (`ext-intl`),
  - every day from **1390 to 1450** against `morilog/jalali` 3.5 and
    `hekmatinasser/verta` 9.3.
- Laravel integration tests on Orchestra Testbench covering casts, validation rules,
  translations, Blade component, helpers, facade and query macros.
- An architecture test (`tests/ArchTest.php`) enforcing strict types and package
  conventions.
- CI runs PHP 8.3, 8.4 and 8.5, plus a Laravel 11/12/13 matrix on PHP 8.4.

## Extended external verification (2026-12-30)

A broader differential audit was run against three independent implementations. All
comparisons use the package's own public conversion API and compare every day in the
stated range or every row of the year table.

| Reference | Range | Scope | Result |
|---|---|---:|---|
| **jalaali-js 2.0.1** (Borkowski algorithm) | Jalali -61 … 3177 | 3,239 year rows (leap, Nowruz, length) | **0 mismatches** |
| **morilog/jalali 3.5.0** | Jalali 1178 … 1633 | 166,550 days, day by day | **0 mismatches** |
| **hekmatinasser/verta 9.3** | Jalali 1178 … 1633 | 166,550 days, day by day | **0 mismatches** |
| **ICU 78.2** (`IntlDateFormatter`, `en_US@calendar=persian`) | Jalali 1178 … 1633 | 166,550 days, day by day | **732 mismatched days**, only in Jalali years 1503 and 1602 |

### About the two ICU differences

ICU's Persian calendar places the leap day differently around two historical years:

| Year | Our package, jalaali-js, morilog, verta | ICU 78.2 |
|---|---|---|
| 1502 | leap (Nowruz 1503 = 2124-03-21) | non-leap (Nowruz 1503 = 2124-03-20) |
| 1601 | leap (Nowruz 1602 = 2223-03-22) | non-leap (Nowruz 1602 = 2223-03-21) |

The one-day offset lasts for the whole of years 1503 and 1602 (366 days each, 732 days
total) and resynchronises afterwards. In the other **454 of the 456 years** in ICU's
supported range, ICU and this package agree exactly. Because `jalaali-js`, `morilog/jalali`
and `hekmatinasser/verta` all agree with this package on those two years, the divergence
is a difference in ICU's leap-year placement, not an error in this package.

### Benchmark data integrity

All benchmark comparisons in [Benchmarks](benchmarks.md) hash the complete output of every
operation across libraries; for the PHP comparison the `xxh64` hash of all 20,000 results
matched for all six operations. Cross-language runs share an identical output checksum
(`53060382`) across PHP, Go and Rust.

## What "verified" means here

- Complete coverage of the supported range: every one of the 3,239 years and all
  leap/Nowruz transitions, plus a full 1,183,020-day conversion round trip.
- Exact agreement with three independent implementations across the full range where they
  are defined (jalaali-js for all years; Morilog and Verta for the entire ICU range).
- Explicit, documented divergence from ICU in two historical years where three other
  implementations side with this package.
- Deterministic formatting, parsing, error codes and DST behaviour fixed by the shared
  vectors and spec.

Next: [Benchmarks](benchmarks.md).
