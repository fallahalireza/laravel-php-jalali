# Benchmarks

Micro-benchmark comparing the core operations of `alirezafallah/laravel-php-jalali` with
`morilog/jalali` 3.5.0 and `hekmatinasser/verta` 9.3 on the same 10,000 pseudo-random
dates.

## Environment

- Date: 2026-12-28
- PHP 8.5.4 CLI (NTS), opcache disabled, xdebug not installed
- Ubuntu 26.04 LTS, 2 vCPU / 3.8 GB RAM (shared VPS)
- PHPBench 1.7.1, 5 revolutions × 3 iterations, median reported below
- Dataset: 10,000 dates, Gregorian years 1900–2100 (fixed seed `1234`)

Run it yourself:

```bash
composer bench
```

## Results

Times are for **10,000 operations** (lower is better). Numbers in parentheses are the
average per operation.

| Operation | alirezafallah/laravel-php-jalali | morilog/jalali | hekmatinasser/verta |
|---|---:|---:|---:|
| Gregorian → Jalali | **19.9 ms** (~2.0 µs) | 86.0 ms (~8.6 µs) | 885.5 ms (~88.5 µs) |
| Jalali → Gregorian | **18.7 ms** (~1.9 µs) | — | — |
| Format `yyyy/MM/dd` | **40.5 ms** (~4.0 µs) | 161.8 ms (~16.2 µs) | 983.8 ms (~98.4 µs) |
| Parse `yyyy/MM/dd` (flexible) | **50.6 ms** (~5.1 µs) | — | — |
| `addMonths(5)` (clamp) | **12.9 ms** (~1.3 µs) | — | — |
| `addDays(100)` | **30.5 ms** (~3.0 µs) | — | — |
| Weekday lookup | **11.9 ms** (~1.2 µs) | — | — |

The benchmark files are in `benchmarks/ConversionBench.php`. Object construction costs are
included for all three libraries in the conversion and format rows; each library is used
through its public API.

## Notes

- These are micro-benchmarks on a shared virtual server without opcache; expect different
  absolute numbers and some variance (±5–15% rstdev) on other machines.
- Speed is a consequence of the design (pure integer arithmetic, no dependency on Carbon or
  `DateTime` for date-only operations, no object graph for formatting), not the primary
  goal. Correctness, explicit semantics and the shared conformance suite come first.
- `morilog/jalali` and `verta` are used as dev-dependencies only for differential testing
  and benchmarks; they are never required at runtime.
