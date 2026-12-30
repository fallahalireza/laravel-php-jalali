# Arithmetic and timezones

All arithmetic is immutable: methods return a new value and never modify the receiver.
The exact semantics are normative in [`spec/SPEC.md`](../spec/SPEC.md).

## Months and years: `MonthOverflow`

Month and year arithmetic can overflow when the target month has fewer days than the
source date. PHP requires an explicit mode (with a safe default):

| Mode | Behaviour | Example: `1403-06-31` + 1 month |
|---|---|---|
| `MonthOverflow::Clamp` (default) | Clamp the day to the last day of the target month | `1403-07-30` |
| `MonthOverflow::Overflow` | Keep the excess days and roll into following months | `1403-08-01` |

```php
use Fallahalireza\Jalali\{JalaliDate, MonthOverflow};

JalaliDate::of(1403, 6, 31)->addMonths(1);                                  // 1403-07-30
JalaliDate::of(1403, 6, 31)->addMonths(1, MonthOverflow::Overflow);         // 1403-08-01
JalaliDate::of(1403, 6, 31)->addMonths(1, 'overflow');                      // string alias
JalaliDate::of(1403, 6, 31)->addMonths(1, 'clamp');                         // string alias
JalaliDate::of(1403, 12, 30)->addYears(1);                                  // 1404-12-29
JalaliDate::of(1403, 1, 31)->subMonths(1);                                  // 1402-12-29
```

Algorithm for `addMonths(n, mode)`:

1. Shift the month index with floor division to get the target `(year, month)`.
2. Compute `maxDay = daysInMonth(targetYear, targetMonth)`.
3. If `day <= maxDay`, the target day is `day`.
4. In `Clamp` mode, the target day is `maxDay`.
5. In `Overflow` mode, the target date is the last day of the target month plus
   `day - maxDay` days, rolling into following months/years as needed.

`addYears(n, mode)` adds `n` to the year and applies the same clamp/overflow rule for the
month. Negative values subtract; `subMonths()` and `subYears()` are explicit helpers.
Any result outside Jalali years `-61..3177` throws `UnsupportedYearException`.

## Days, weeks and boundaries

- `addDays(n)` / `subDays(n)` add days using JDN arithmetic.
- `addWeeks(n)` is `addDays(7n)`; `subWeeks(n)` is the inverse.
- `startOfWeek(firstDay = Saturday)` and `endOfWeek(firstDay)` are inclusive (start + 6
  days). The default week starts on Saturday; any `Weekday` enum or English name is
  accepted.
- `startOfMonth()` / `endOfMonth()`, `startOfYear()` (1 Farvardin) and `endOfYear()` (last
  day of Esfand) are available on both dates and date-times.
- For `JalaliDateTime`, start boundaries use `00:00:00.000000` and end boundaries use
  `23:59:59.999999` in the same timezone.

```php
JalaliDate::of(1403, 1, 1)->startOfWeek();              // 1402-12-26 (Saturday)
JalaliDate::of(1403, 1, 1)->endOfWeek();                // 1403-01-03 (Friday)
JalaliDate::of(1403, 1, 1)->startOfWeek('friday');      // 1402-12-25
JalaliDate::of(1403, 5, 15)->startOfYear();             // 1403-01-01
JalaliDate::of(1403, 5, 15)->endOfYear();               // 1403-12-30

JalaliDateTime::of(1403, 1, 1, 15, 30, 0, 0, 'Asia/Tehran')->startOfDay()->toJalaliString();
// 1403-01-01T00:00:00+03:30
```

## Differences and periods

`JalaliDate` differences are **signed**: positive when the argument is later, negative
when it is earlier.

```php
$a = JalaliDate::of(1403, 1, 1);
$b = JalaliDate::of(1403, 1, 11);

$a->diffInDays($b);    // 10
$b->diffInDays($a);    // -10
$a->diffInMonths(JalaliDate::of(1403, 2, 1)); // 1
$a->diffInYears(JalaliDate::of(1404, 1, 1));  // 1
$a->diff($b);          // Period(years: 0, months: 0, days: 10)
```

Definitions:

- `diffInDays(other)` is `jdn(other) - jdn(this)`.
- For `other >= this`, `diffInMonths(other)` is the largest `n >= 0` such that
  `this.addMonths(n, Clamp) <= other`. For `other < this` it is
  `-other.diffInMonths(this)`.
- `diffInYears(other)` uses the same definition with `addYears(n, Clamp)`.
- `diff(other)` decomposes the range into a signed `Period`:
  - If `other < this`, negate `other.diff(this)`.
  - `years = diffInYears(other)`, `cursor = this.addYears(years, Clamp)`,
    `months = cursor.diffInMonths(other)`,
    `cursor = cursor.addMonths(months, Clamp)`, `days = cursor.diffInDays(other)`.
  - Invariant: `this.addYears(years).addMonths(months, Clamp).addDays(days) == other`.
  - All non-zero components share the same sign.

`JalaliDate::diffForHumans($other, $locale, $absolute)` returns a localized phrase such as
`۱ هفته پیش` or `1 week`; pass `$absolute = true` to omit direction. It uses the locale's
relative-time data (`fa-IR`, `fa-AF`, `en`).

### Date-time differences

For `JalaliDateTime`, elapsed-time differences and calendar-day differences are distinct:

- `diffInSeconds/minutes/hours/days` subtract exact instants
  (`other.timestamp() - this->timestamp()`) and truncate toward zero.
- `diffInCalendarDays(other)` compares civil dates (`this->date->diffInDays(other->date)`).

## Timezone model

`JalaliDate` is a **civil date**: it has no time and no timezone and represents a day on
the Solar Hijri calendar. `JalaliDateTime` stores an exact instant plus its Jalali civil
components in an explicit timezone. The model distinguishes wall-clock and instant
operations.

### Wall-clock factories

`of()`, `fromDate()`, flexible/pattern wall parsing, `withDate()`, `withTime()` and
calendar arithmetic interpret the local components in the given timezone:

- **DST gap (non-existent local time):** the value is shifted forward by the gap duration.
  In `Asia/Tehran`, `1400-01-02 00:30` becomes `01:30` at the jump from `+03:30` to
  `+04:30`.
- **DST overlap (ambiguous local time):** resolves to the offset in effect after the
  transition (the later occurrence), matching PHP's `DateTimeImmutable`.

### Instant factories

`fromDateTime()`, `fromInstant()`, `fromTimestamp()` and `now()` preserve the exact
instant and convert display components into the target timezone. `fromDateTime()` keeps
the input's own timezone.

### Elapsed vs calendar arithmetic

- `addHours()`, `addMinutes()`, `addSeconds()` operate on the instant.
- `addDays()`, `addWeeks()`, `addMonths()`, `addYears()` operate on wall-clock components,
  so a day across a DST transition may be 23 or 25 elapsed hours.

```php
use Fallahalireza\Jalali\JalaliDateTime;

$beforeDst = JalaliDateTime::of(1400, 1, 1, 23, 30, 0, 0, 'Asia/Tehran');
$beforeDst->addHours(1)->toJalaliString();  // 1400-01-02T01:30:00+04:30
$beforeDst->addDays(1)->toJalaliString();   // 1400-01-02T23:30:00+04:30

JalaliDateTime::of(1400, 1, 2, 0, 30, 0, 0, 'Asia/Tehran')->hour; // 1

$instant = JalaliDateTime::fromInstant(new DateTimeImmutable('2024-03-20T09:00:00Z'), 'Asia/Tehran');
$instant->toJalaliString();                 // 1403-01-01T12:30:00+03:30
$instant->withTimezone('UTC')->toJalaliString(); // 1403-01-01T09:00:00+00:00
```

Comparisons (`equals`, `isBefore`, `isAfter`, `isBetween`, `min`, `max`) always compare
exact instants, never wall-clock strings. Two date-times representing the same instant in
different timezones are equal.

Next: [Correctness](correctness.md).
