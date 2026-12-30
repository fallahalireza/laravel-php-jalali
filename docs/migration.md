# Migration guide

This guide maps common APIs from `morilog/jalali` and `hekmatinasser/verta` to
`alirezafallah/laravel-php-jalali`. The packages can be installed side by side; our global helper is
named `jalali_format()` (not `jalali()`) to avoid collisions.

## From `morilog/jalali`

| morilog/jalali | alirezafallah/laravel-php-jalali |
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

| verta | alirezafallah/laravel-php-jalali |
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
