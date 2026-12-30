# API reference

All core classes live in `Alirezafallah\Jalali`; the Laravel integration lives in
`Alirezafallah\Jalali\Laravel`. Unless stated otherwise, methods return a new immutable
value and throw one of the exceptions listed at the end.

## Core value types

### `JalaliDate`

Public readonly fields: `int $year`, `int $month`, `int $day`.

| Group | Methods |
|---|---|
| Factories | `of(y, m, d)`, `fromJdn(jdn)`, `fromGregorian(gy, gm, gd)`, `fromGregorianDate(GregorianDate)`, `fromDateTime(DateTimeInterface)`, `fromInstant(DateTimeInterface, DateTimeZone\|string\|null)`, `fromTimestamp(int, DateTimeZone\|string\|null)`, `today(tz, ?ClockInterface)`, `now(tz, ?ClockInterface)` |
| Parsing | `parse(string, ?pattern, Locale\|string\|null)`, `tryParse(...)`, `fromFormat(string, pattern, ?locale)`, `fromString(string)` |
| Info | `month(): Month`, `weekday(): Weekday`, `dayOfWeek(): Weekday`, `isLeapYear()`, `daysInMonth()`, `daysInYear()`, `isFirstDayOfMonth()`, `isLastDayOfMonth()`, `dayOfYear()`, `weekOfYear(weekStart = null)` |
| Arithmetic | `addDays(n)`, `subDays(n)`, `addWeeks(n)`, `subWeeks(n)`, `addMonths(n, MonthOverflow\|string = Clamp)`, `subMonths(...)`, `addYears(n, mode = Clamp)`, `subYears(...)`, `startOfWeek(firstDay = null)`, `endOfWeek(firstDay = null)`, `startOfMonth()`, `endOfMonth()`, `startOfYear()`, `endOfYear()` |
| Comparison | `compareTo(other)`, `equals(other)`, `isBefore(other)`, `isBeforeOrEqual(other)`, `isAfter(other)`, `isAfterOrEqual(other)`, `isBetween(start, end, inclusive = true)`, `min(other)`, `max(other)`, `clamp(min, max)` |
| Differences | `diffInDays(other)`, `diffInMonths(other)`, `diffInYears(other)`, `diff(other): Period`, `diffForHumans(?other, ?locale, absolute = false)` |
| Iteration | `until(end): DateRange` |
| Output | `format(pattern = 'yyyy/MM/dd', ?locale, ?digits)`, `toPersianString(pattern = 'yyyy/MM/dd')`, `toLongString(?locale)`, `toJdn()`, `toGregorian(): GregorianDate`, `toDateString()`, `toDateTimeImmutable(?tz)`, `toJalaliString()`, `toArray()`, `jsonSerialize()`, `__toString()` |

### `JalaliDateTime`

Public fields: `JalaliDate $date`, `int $hour`, `int $minute`, `int $second`,
`int $microsecond`, `DateTimeZone $timezone`.

| Group | Methods |
|---|---|
| Factories | `of(y, m, d, h = 0, i = 0, s = 0, us = 0, ?tz)`, `fromDate(JalaliDate, h, i, s, us, ?tz)`, `fromDateTime(DateTimeInterface)`, `fromInstant(DateTimeInterface, ?tz)`, `fromTimestamp(int, ?tz)`, `now(?tz, ?ClockInterface)` |
| Parsing | `parse(string, ?pattern, ?locale, ?timezone)`, `tryParse(...)`, `fromFormat(string, pattern, ?locale, ?timezone)`, `fromString(string)` |
| Accessors | `toDate()`, `toGregorian()`, `timezoneName()`, `timestamp()`, `offsetSeconds()`, `toDateTimeImmutable()`, `toGregorianIso8601()` |
| With/timezone | `withTimezone(tz)`, `withDate(JalaliDate)`, `withTime(h, i, s = 0, us = 0)` |
| Boundaries | `startOfDay()`, `endOfDay()`, `startOfHour()`, `endOfHour()`, `startOfWeek()`, `endOfWeek()`, `startOfMonth()`, `endOfMonth()`, `startOfYear()`, `endOfYear()` |
| Arithmetic | `addDays(n)`, `subDays(n)`, `addWeeks(n)`, `subWeeks(n)`, `addMonths(n, mode = Clamp)`, `subMonths(...)`, `addYears(n, mode = Clamp)`, `subYears(...)`, `addHours(n)`, `subHours(n)`, `addMinutes(n)`, `subMinutes(n)`, `addSeconds(n)`, `subSeconds(n)` |
| Comparison | `compareTo(other)`, `equals(other)`, `isBefore(other)`, `isBeforeOrEqual(other)`, `isAfter(other)`, `isAfterOrEqual(other)`, `isBetween(start, end, inclusive = true)`, `min(other)`, `max(other)` |
| Differences | `diffInSeconds(other)`, `diffInMinutes(other)`, `diffInHours(other)`, `diffInDays(other)`, `diffInCalendarDays(other)`, `diffForHumans(?other, ?locale, absolute = false)` |
| Output | `format(pattern = 'yyyy/MM/dd HH:mm:ss', ?locale, ?digits)`, `toPersianString(pattern = 'yyyy/MM/dd HH:mm')`, `toJalaliString()`, `toArray()`, `jsonSerialize()`, `__toString()` |

### `GregorianDate`

Public readonly fields `int $year`, `int $month`, `int $day`.

`of()`, `fromJdn()`, `fromDateTimeInterface()`, `isLeapYear(year)`, `daysInMonth(year, month)`,
`toJdn()`, `toJalali()`, `addDays(n)`, `diffInDays(other)`, `compareTo()`, `equals()`,
`isBefore()`, `isAfter()`, `toDateTimeImmutable(?tz)`, `toDateString()`, `jsonSerialize()`,
`__toString()`.

### `Period`

Public readonly fields `int $years`, `int $months`, `int $days`; methods `isZero()`,
`isNegative()`, `negate()`, `invert()`, `equals()`, `toArray()`, `jsonSerialize()`,
`__toString()`.

### `DateRange`

`start` and `end` public `JalaliDate` fields. Implements `Countable`,
`IteratorAggregate`, `JsonSerializable`: `getIterator()`, `count()`, `contains(date)`,
`toArray()`, `getArrayIterator()`, `jsonSerialize()`.

## Enums

- `Month: int` — `Farvardin = 1` … `Esfand = 12`; `daysInYear(year)`, `isSummer()`,
  `label(?locale)`, `shortLabel(?locale)`, `toPersian()`.
- `Weekday: int` — `Saturday = 0` … `Friday = 6`; `fromName()`, `fromIsoNumber()`,
  `isoNumber()`, `plus(days)`, `isFriday()`, `isWeekend()`, `label()`, `shortLabel()`,
  `narrowLabel()`.
- `MonthOverflow: string` — `Clamp = 'clamp'`, `Overflow = 'overflow'`; `resolve()`.
- `Digits: string` — `Latin = 'latin'`, `Persian = 'persian'`, `ArabicIndic = 'arabic'`;
  `convert()`, `char()`, `normalize()`, `resolve()`.

## Calendar math

`Alirezafallah\Jalali\Calendar\SolarHijri`:

```php
SolarHijri::MIN_YEAR; // -61
SolarHijri::MAX_YEAR; // 3177
SolarHijri::isSupportedYear(int): bool
SolarHijri::assertSupportedYear(int): void
SolarHijri::isLeapYear(int): bool
SolarHijri::daysInYear(int): int
SolarHijri::daysInMonth(int year, int month): int
SolarHijri::isValidDate(int y, int m, int d): bool
SolarHijri::assertValidDate(int y, int m, int d): void
SolarHijri::nowruzGregorian(int year): GregorianDate
SolarHijri::gregorianToJdn(int gy, int gm, int gd): int
SolarHijri::jdnToGregorian(int jdn): GregorianDate
SolarHijri::jalaliToJdn(int jy, int jm, int jd): int
SolarHijri::jdnToJalali(int jdn): array // [year, month, day]
SolarHijri::weekdayFromJdn(int jdn): Weekday
SolarHijri::dayOfYear(int jy, int jm, int jd): int
SolarHijri::weekOfYear(int jy, int jm, int jd, Weekday|string|null $weekStart = null): int
SolarHijri::shiftMonth(int year, int month, int months): array // [year, month]
```

## Locales and formatting

- `Locales::get(Locale|string|null)`, `byCode(code)`, `faIR()`, `faAF()`, `en()`,
  `default()`, `codes()`, `flush()`.
- `Locale`: public fields `code`, `label`, `direction`, `months`, `monthsShort`,
  `weekdays`, `weekdaysShort`, `weekdaysNarrow`, `am`, `pm`, `digits`, `weekStart`,
  `relative`; methods `isRtl()`, `monthName()`, `monthShortName()`, `weekdayName()`,
  `weekdayShortName()`, `weekdayNarrowName()`, `monthByName()`, `weekdayByName()`,
  `amVariants()`, `pmVariants()`, `relativeWord()`, `relativePhrase()`.
- `Formatting\Formatter::format(JalaliDate, ?JalaliDateTime, pattern, Locale, Digits)`.
- `Formatting\Parser::parse(input, pattern, Locale, defaultTimezone)` returns
  `ParsedDateTime` (`year`, `month`, `day`, `hour`, `minute`, `second`, `microsecond`,
  `timezone`).
- `Formatting\PatternTokenizer::tokenize(pattern)` and `assertSupported(token, pattern)`.
- `Formatting\PersianNumberToWords::convert(int $number, bool $ordinal = false): string`.
- `Formatting\RelativeTime::forDate(...)`, `forDateTime(...)`.
- `Formatting\TextNormalizer::input()`, `letters()`, `name()`.

## Laravel layer

| Class | Purpose and public API |
|---|---|
| `Laravel\JalaliServiceProvider` | Registers the `JalaliManager` singleton, publishes `jalali-config` / `jalali-lang`, loads translations, Blade component, `Rule` macros and query macros |
| `Laravel\JalaliManager` | `timezone()`, `locale()`, `digits()`, `weekStart()`, `databaseFormat()`, `today()`, `now()`, `parseDate()`, `parseDateTime()`, `isLeapYear()`, `daysInMonth()`, `toJalali(mixed)`, `format(...)`, `formatDate(...)`, `formatDateTime(...)` |
| `Laravel\Facades\Jalali` | Facade resolving `JalaliManager` |
| `Laravel\Casts\JalaliDateCast` | Eloquent cast `JalaliDate <-> DATE` (`get`, `set`, `serialize`) |
| `Laravel\Casts\JalaliDateTimeCast` | Eloquent cast `JalaliDateTime <-> DATETIME` (`get`, `set`, `serialize`) |
| `Laravel\Validation\JalaliDateRule` | Validates flexible Jalali dates |
| `Laravel\Validation\JalaliDateTimeRule` | Validates flexible Jalali date-times |
| `Laravel\Validation\JalaliFormatRule(string $pattern, ?string $locale = null)` | Validates a date against a strict pattern |
| `Laravel\Blade\JalaliDateComponent` | `<x-jalali-date>` component; props `value`, `format`, `locale`, `digits`; methods `render()`, `formatted()`, `datetime()` |
| `Laravel\Query\QueryMacros` | Registers `whereJalaliDate` and `whereJalaliBetween` on Eloquent/query builders |

Helpers: `jalali_format($value, ?$format, ?$locale, ?$digits): string`,
`jalali_today(): JalaliDate`, `jalali_now(): JalaliDateTime`.

`Rule` macros: `Rule::jalaliDate()`, `Rule::jalaliDateTime()`,
`Rule::jalaliFormat(string $pattern, ?string $locale = null)`.

## Exceptions

All implement `Alirezafallah\Jalali\Exceptions\JalaliException`:

- `InvalidDateException`
- `UnsupportedYearException`
- `ParseException`
- `InvalidPatternException`
- `InvalidLocaleException`

## Configuration keys

| Key | Env | Default |
|---|---|---|
| `timezone` | `JALALI_TIMEZONE` | `Asia/Tehran` |
| `locale` | `JALALI_LOCALE` | `fa-IR` |
| `digits` | `JALALI_DIGITS` | `latin` |
| `week_start` | `JALALI_WEEK_START` | `saturday` |
| `database_format` | `JALALI_DATABASE_FORMAT` | `gregorian` |
