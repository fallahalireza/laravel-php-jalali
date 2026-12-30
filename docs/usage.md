# Usage

All core types live in `Fallahalireza\Jalali` and are immutable. Examples below assume
`use Fallahalireza\Jalali\{JalaliDate, JalaliDateTime, GregorianDate, MonthOverflow, Digits, Weekday, Period};`
as needed.

## Creating dates

```php
use Fallahalireza\Jalali\JalaliDate;

$date = JalaliDate::of(1403, 1, 1);                 // 1403-01-01
$date = new JalaliDate(1403, 1, 1);                 // equivalent
$date = JalaliDate::fromGregorian(2024, 3, 20);     // 1403-01-01
$date = JalaliDate::fromJdn(2460390);               // 1403-01-01
$date = JalaliDate::fromDateTime(new DateTimeImmutable('2024-03-20 12:00', new DateTimeZone('Asia/Tehran')));
$date = JalaliDate::fromInstant(new DateTimeImmutable('2024-03-20T09:00:00Z'), 'Asia/Tehran');
$date = JalaliDate::fromTimestamp(1_710_880_200, 'Asia/Tehran');
$date = JalaliDate::today('Asia/Tehran');           // optional PSR-20 ClockInterface as 2nd argument
$date = JalaliDate::now();                          // alias of today()
```

Public fields are `year`, `month` and `day` (integers). Constructing an invalid date or a
year outside `-61..3177` throws `InvalidDateException` or `UnsupportedYearException`.

### Parsing

```php
use Fallahalireza\Jalali\JalaliDate;

JalaliDate::parse('1403/01/01');                        // flexible: - / . separators
JalaliDate::parse('۱۴۰۳/۰۱/۰۱');                        // Persian digits are normalised
JalaliDate::parse('1403-01-01', 'yyyy-MM-dd');          // strict pattern parse
JalaliDate::fromFormat('چهارشنبه ۱ فروردین ۱۴۰۳', 'EEEE d MMMM yyyy', 'fa-IR');
JalaliDate::tryParse('not a date');                     // null instead of throwing
```

`parse()` accepts optional `$format` and `$locale`; `tryParse()` returns `null` on any
`JalaliException`. See [Formatting and parsing](formatting-and-parsing.md) for the full
token table and rules.

## Converting and serialising

```php
$date = JalaliDate::of(1403, 1, 1);

$date->toGregorian()->toDateString();        // "2024-03-20"
$date->toGregorian();                        // GregorianDate(2024, 3, 20)
$date->toJdn();                              // 2460390
$date->toJalaliString();                     // "1403-01-01" (canonical Jalali string)
$date->toDateString();                       // "2024-03-20" (Gregorian YYYY-MM-DD)
(string) $date;                              // "1403-01-01"
$date->toDateTimeImmutable('Asia/Tehran');   // 2024-03-20 00:00:00 +03:30
json_encode($date);                          // '"1403-01-01"'
$date->toArray();                            // ['year' => 1403, 'month' => 1, 'day' => 1]
```

`GregorianDate` is the inverse civil type: `GregorianDate::of(2024, 3, 20)->toJalali()`,
`->toDateTimeImmutable()`, `->addDays()`, `->diffInDays()`, `->compareTo()`,
`->toDateString()`, etc.

## Calendar information

```php
$date = JalaliDate::of(1403, 1, 1);

$date->isLeapYear();          // true
$date->daysInMonth();         // 31
$date->daysInYear();          // 366
$date->month();               // Month::Farvardin
$date->weekday();             // Weekday::Wednesday
$date->dayOfWeek();           // alias of weekday()
$date->dayOfYear();           // 1
$date->weekOfYear();          // 1 (weeks start on Saturday by default)
$date->weekOfYear('friday');  // custom week start
$date->isFirstDayOfMonth();   // true
$date->isLastDayOfMonth();    // false
```

Calendar helpers are available without objects:

```php
use Fallahalireza\Jalali\Calendar\SolarHijri;

SolarHijri::MIN_YEAR;                    // -61
SolarHijri::MAX_YEAR;                    // 3177
SolarHijri::isSupportedYear(1403);       // true
SolarHijri::isLeapYear(1403);            // true
SolarHijri::daysInMonth(1403, 12);       // 30
SolarHijri::isValidDate(1404, 12, 30);   // false
```

## Arithmetic

Every modification returns a new value. Month and year arithmetic defaults to `Clamp`.

```php
use Fallahalireza\Jalali\{JalaliDate, MonthOverflow};

JalaliDate::of(1403, 1, 1)->addDays(100);                    // 1403-04-08
JalaliDate::of(1403, 1, 1)->subDays(1);                      // 1402-12-29
JalaliDate::of(1403, 1, 1)->addWeeks(2);                     // 1403-01-15
JalaliDate::of(1403, 6, 31)->addMonths(1);                   // 1403-07-30 (Clamp)
JalaliDate::of(1403, 6, 31)->addMonths(1, MonthOverflow::Overflow); // 1403-08-01
JalaliDate::of(1403, 12, 30)->addYears(1);                   // 1404-12-29 (Clamp)
JalaliDate::of(1403, 1, 1)->startOfWeek();                   // 1402-12-26 (Saturday)
JalaliDate::of(1403, 1, 1)->endOfWeek();                     // 1403-01-03 (Friday)
JalaliDate::of(1403, 1, 15)->startOfMonth();                 // 1403-01-01
JalaliDate::of(1403, 1, 15)->endOfMonth();                   // 1403-01-31
JalaliDate::of(1403, 5, 15)->startOfYear();                  // 1403-01-01
JalaliDate::of(1403, 5, 15)->endOfYear();                    // 1403-12-30
```

The `MonthOverflow` enum and string aliases `'clamp'` / `'overflow'` are both accepted.

## Comparisons and differences

Dates are ordered by `(year, month, day)`; date-times by exact instant.

```php
$a = JalaliDate::of(1403, 1, 1);
$b = JalaliDate::of(1403, 1, 11);

$a->compareTo($b);                 // -1
$a->equals(JalaliDate::of(1403, 1, 1)); // true
$a->isBefore($b);                  // true
$a->isBeforeOrEqual($a);           // true
$a->isAfter($b);                   // false
$a->isBetween($a, $b);             // true
$a->min($b);                       // $a
$a->max($b);                       // $b
$a->clamp($b, JalaliDate::of(1404, 1, 1)); // $b

$a->diffInDays($b);                // 10   (signed: positive when $b is later)
$b->diffInDays($a);                // -10
$a->diffInMonths(JalaliDate::of(1403, 2, 1)); // 1
$a->diff($b);                      // Period(years: 0, months: 0, days: 10)
$a->diffForHumans($b);             // "۱ هفته پیش"
$a->diffForHumans($b, 'en', true);// "1 week"
```

`Period` exposes `years`, `months`, `days`, plus `isZero()`, `isNegative()`, `negate()`,
`equals()`, `toArray()` and string formatting (`"0y 0m 10d"`). The invariants for signed
differences and period decomposition are documented in
[Arithmetic and timezones](arithmetic-and-timezones.md).

## Iteration

```php
foreach (JalaliDate::of(1403, 12, 29)->until(JalaliDate::of(1404, 1, 2)) as $day) {
    echo $day; // 1403-12-29, 1403-12-30, 1404-01-01, 1404-01-02
}

$range = JalaliDate::of(1403, 1, 1)->until(JalaliDate::of(1403, 1, 31));
count($range);                          // 31
$range->contains(JalaliDate::of(1403, 1, 15)); // true
$range->toArray();                      // list<JalaliDate>
```

`until()` and `DateRange` are inclusive.

## Date-times and timezones

```php
use Fallahalireza\Jalali\JalaliDateTime;

$dt = JalaliDateTime::of(1403, 1, 1, 12, 30, 45, 123456, 'Asia/Tehran');
$dt->date;                                    // JalaliDate(1403, 1, 1)
$dt->hour; $dt->minute; $dt->second; $dt->microsecond; $dt->timezone;
$dt->timestamp();                             // Unix timestamp of the exact instant
$dt->offsetSeconds();                         // 12600 (+03:30)
$dt->timezoneName();                          // "Asia/Tehran"
$dt->toJalaliString();                        // "1403-01-01T12:30:45.123456+03:30"
$dt->toGregorianIso8601();                    // "2024-03-20T12:30:45+03:30"
$dt->toDateTimeImmutable();                   // PHP DateTimeImmutable of the same instant
$dt->toDate();                                // JalaliDate(1403, 1, 1)
$dt->withTimezone('UTC')->toJalaliString();   // "1403-01-01T09:00:45.123456+00:00"
$dt->withDate(JalaliDate::of(1403, 2, 1));
$dt->withTime(8, 0);
```

Factories:

```php
JalaliDateTime::of(1403, 1, 1, 12, 30, 0, 0, 'Asia/Tehran');
JalaliDateTime::fromDate(JalaliDate::of(1403, 1, 1), 12, 30);
JalaliDateTime::fromDateTime(new DateTimeImmutable('2024-03-20 12:30:00+03:30'));
JalaliDateTime::fromInstant(new DateTimeImmutable('2024-03-20T09:00:00Z'), 'Asia/Tehran');
JalaliDateTime::fromTimestamp(1_710_880_200, 'Asia/Tehran');
JalaliDateTime::now('Asia/Tehran');            // optional ClockInterface
JalaliDateTime::parse('1403-01-01T12:30:45+03:30');
JalaliDateTime::parse('1403/01/01 12:30');
JalaliDateTime::parse('1403/01/01 12:30', 'yyyy/MM/dd HH:mm');
JalaliDateTime::tryParse('invalid');           // null
JalaliDateTime::fromFormat('۱۴۰۳/۰۱/۰۱ ۱۲:۳۰', 'yyyy/MM/dd HH:mm');
```

Date-time arithmetic distinguishes calendar operations from elapsed-time operations:

```php
$beforeDst = JalaliDateTime::of(1400, 1, 1, 23, 30, 0, 0, 'Asia/Tehran');
$beforeDst->addHours(1)->toJalaliString();  // 1400-01-02T01:30:00+04:30 (DST jump)
$beforeDst->addDays(1)->toJalaliString();   // 1400-01-02T23:30:00+04:30 (wall clock preserved)

JalaliDateTime::of(1400, 1, 2, 0, 30, 0, 0, 'Asia/Tehran')->hour; // 1 (gap shifted forward)
```

See [Arithmetic and timezones](arithmetic-and-timezones.md) for the complete model.

## Formatting quick reference

```php
$date = JalaliDate::of(1403, 1, 1);

$date->format('yyyy/MM/dd');                             // "1403/01/01"
$date->format('yyyy/MM/dd', 'fa-IR', 'persian');         // "۱۴۰۳/۰۱/۰۱"
$date->format('EEEE d MMMM yyyy', 'fa-IR', 'persian');   // "چهارشنبه ۱ فروردین ۱۴۰۳"
$date->format('EEEE d MMMM yyyy', 'fa-AF', 'persian');   // "چهارشنبه ۱ حمل ۱۴۰۳"
$date->toPersianString();                                // "۱۴۰۳/۰۱/۰۱"
$date->toLongString();                                   // "یکم فروردین هزار و چهارصد و سه"
$date->toLongString('en');                               // "Farvardin 1, 1403"
```

## Persian extras

```php
use Fallahalireza\Jalali\Formatting\PersianNumberToWords;

PersianNumberToWords::convert(1403);        // "هزار و چهارصد و سه"
PersianNumberToWords::convert(1403, true);  // "هزار و چهارصد و سوم"
PersianNumberToWords::convert(21, true);    // "بیست و یکم"
```

## Next steps

- Connect the package to Laravel: [Laravel integration](laravel-integration.md)
- Understand patterns and parsing: [Formatting and parsing](formatting-and-parsing.md)
- Review the public surface: [API reference](api-reference.md)
