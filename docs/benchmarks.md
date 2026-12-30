# Benchmarks

This page reports measured performance of `alirezafallah/laravel-php-jalali` against
`morilog/jalali` 3.5.0 and `hekmatinasser/verta` 9.3, and compares the core operations of
the PHP, Go and Rust sibling packages. All numbers were measured on the same machine and
dataset on **2026-12-30**.

> These are micro-benchmarks of pure calendar operations. In a typical Laravel request,
> database, network and framework costs dominate; the numbers matter most for bulk
> imports/exports, reporting loops, high-throughput APIs and formatting-heavy views.

## Environment

- 2 vCPU container on an AMD Ryzen 9 9950X host, 3.8 GB RAM, Ubuntu 26.04 LTS
- PHP 8.5.4 (NTS), no Xdebug
- PHP-FPM settings on this server: `opcache.enable=1`, `opcache.jit=disable`
- Go 1.27.5, Rust 1.99.0 (release, thin LTO)
- Machine idle during measurement; median of 5 timed runs after a warm-up run

## PHP vs. morilog/jalali and hekmatinasser/verta

**Dataset:** 20,000 deterministic Jalali dates (years 1200–1529, months 1–12, days 1–28).
Days 1–28 avoid month-end clamping ambiguity so every library computes the same result.
**Integrity check:** the complete output of all six operations was hashed with `xxh64` for
each library, and all three libraries matched on every operation (see
[Benchmark data integrity](#benchmark-data-integrity) for a known `addMonths` caveat in
Morilog on month-end dates).

Primary results use the production-like PHP-FPM configuration (**opcache on, JIT off**).
Times are per operation; lower is better.

| Operation | laravel-php-jalali | morilog/jalali | hekmatinasser/verta | Speedup vs Morilog / Verta |
|---|---:|---:|---:|---:|
| Gregorian → Jalali | **1.91 µs** | 8.62 µs | 3.62 µs | **4.5x / 1.9x** |
| Jalali → Gregorian | **1.27 µs** | 7.04 µs | 11.49 µs | **5.5x / 9.1x** |
| `format` (`yyyy/MM/dd`) | **3.98 µs** | 15.07 µs | 10.20 µs | **3.8x / 2.6x** |
| `parse` (`1403/01/01`) | **3.63 µs** | 27.36 µs | 8.87 µs | **7.5x / 2.4x** |
| `addMonths(5)` (clamped) | **0.91 µs** | 122.57 µs | 17.09 µs | **134.3x / 18.7x** |
| `addDays(100)` | **3.80 µs** | 34.53 µs | 9.23 µs | **9.1x / 2.4x** |

### With JIT tracing enabled

`opcache.jit=tracing` speeds up this package noticeably; the two reference libraries
change little in production mode.

| Operation | laravel-php-jalali | morilog/jalali | hekmatinasser/verta | Speedup vs Morilog / Verta |
|---|---:|---:|---:|---:|
| Gregorian → Jalali | **1.61 µs** | 8.56 µs | 4.01 µs | **5.3x / 2.5x** |
| Jalali → Gregorian | **0.92 µs** | 6.34 µs | 11.28 µs | **6.9x / 12.3x** |
| `format` | **3.44 µs** | 10.30 µs | 7.28 µs | **3.0x / 2.1x** |
| `parse` | **2.53 µs** | 17.16 µs | 9.03 µs | **6.8x / 3.6x** |
| `addMonths(5)` | **0.53 µs** | 72.28 µs | 12.49 µs | **136.4x / 23.6x** |
| `addDays(100)` | **1.28 µs** | 20.38 µs | 7.95 µs | **15.9x / 6.2x** |

### Why opcache matters for Verta

Without opcache (plain CLI), Verta becomes dramatically slower because its locale/name
lookup uses `include` on files that are recompiled on each call. For example, Gregorian →
Jalali took **95.3 µs** per operation for Verta with opcache off versus **3.62 µs** with
opcache on. Always compare PHP libraries under the production configuration; this
documentation uses opcache-on numbers as the primary result. The package itself improves
from 2.80 µs to 1.91 µs for that operation when opcache is enabled.

## PHP, Go and Rust sibling packages

**Dataset:** 100,000 deterministic dates shared by all three implementations.
**Integrity check:** every operation produced the same output checksum
(`53,060,382`) in PHP, Go and Rust. Median of 5 runs after warm-up; numbers are nanoseconds
per operation.

| Operation | PHP (CLI, no opcache) | PHP (opcache+JIT) | Go 1.27 | Rust 1.99 |
|---|---:|---:|---:|---:|
| Gregorian → Jalali | 2151.8 ns | 887.3 ns | 54.8 ns | **36.4 ns** |
| Jalali → Gregorian | 1615.8 ns | 518.0 ns | 35.9 ns | **24.7 ns** |
| `format` | 3456.3 ns | 2185.7 ns | 846.6 ns | **206.4 ns** |
| `parse` | 3379.1 ns | 2573.4 ns | 303.0 ns | **80.1 ns** |
| `addMonths` | 705.4 ns | 385.5 ns | **5.6 ns** | 8.1 ns |
| `addDays` | 3078.4 ns | 1147.8 ns | 70.0 ns | **58.8 ns** |

With JIT, PHP is roughly **14–24x slower than Go** and **21–48x slower than Rust** for
the conversion operations; the gap is larger for `addMonths` (Go/Rust are ~48–69x faster)
and smaller for `format` (~2.6x vs Go). Rust is fastest overall; Go is slightly faster for
`addMonths`. The design and semantics are identical across all three packages.

## Benchmark data integrity

- **Dataset isolation.** The PHP library comparison uses Jalali years 1200–1529 with days
  1–28; the cross-language comparison uses a separate deterministic dataset of 100,000
  dates. Both are reproducible from the scripts listed below.
- **Full output hashing.** For the PHP comparison, the output of every operation is hashed
  and required to match across all libraries before timings are reported.
- **Cross-language checksum.** PHP, Go and Rust produced the identical checksum
  `53,060,382` on the 100,000-date dataset.
- **Known Morilog `addMonths` discrepancy.** On a wider random set that includes month-end
  dates, `morilog/jalali` 3.5.0 returned a date one day short in **81 of 20,000** cases
  (for example `1314-09-30 + 5 months` → `1315-02-29`, while the correct result and both
  this package and Verta return `1315-02-30`). The benchmark dataset therefore uses days
  1–28; Verta matched this package on all 20,000 wider-set cases.

## Reproduce

Run the PHP comparison (opcache on, JIT off, 20,000 dates):

```bash
composer bench:compare
```

Run the PHP core benchmark used in the cross-language comparison (opcache+JIT, 100,000
dates):

```bash
composer bench:core
```

Run the Go and Rust equivalents from their repositories:

```bash
go run ./benchmarks          # Laravel Go package
cargo run --release --example benchmark   # Laravel Rust package
```

`composer bench` still runs the bundled PhpBench suite
(`benchmarks/ConversionBench.php`) for quick iteration. PhpBench runs in CLI without
opcache, so use `bench:compare` for production-representative numbers.

**Caveats:** these figures are a representative run on a shared VPS. Absolute numbers
depend on CPU, PHP build, opcache/JIT settings and system load; repeat runs on the same
machine vary by roughly ±10–30% (JIT tracing and short loops are noisier than opcache-only
runs). Compare ratios and trends rather than exact absolute values across machines; for
publishable numbers, run the scripts several times on an idle machine and take medians.
