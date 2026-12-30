# Laravel integration

The Laravel layer is auto-discovered through `Fallahalireza\Jalali\Laravel\JalaliServiceProvider`.
It reads configuration from `config/jalali.php` (see
[Installation and setup](installation-and-setup.md#configuration)) and uses the
`jalali.*` keys for timezone, locale, digits, week start and database format.

## Eloquent casts

Use `JalaliDateCast` for `DATE` columns and `JalaliDateTimeCast` for `DATETIME`/timestamp
columns.

```php
use Fallahalireza\Jalali\Laravel\Casts\JalaliDateCast;
use Fallahalireza\Jalali\Laravel\Casts\JalaliDateTimeCast;

final class Post extends Model
{
    protected function casts(): array
    {
        return [
            'publish_date' => JalaliDateCast::class,
            'published_at' => JalaliDateTimeCast::class,
        ];
    }
}
```

```php
$post->publish_date = JalaliDate::of(1403, 1, 1); // stored as "2024-03-20"
$post->published_at = JalaliDateTime::of(1403, 1, 1, 12, 30, 0, 0, 'Asia/Tehran');

$post->refresh()->publish_date;          // JalaliDate(1403, 1, 1)
$post->toArray()['publish_date'];        // "1403-01-01"
```

`JalaliDateCast`:

- `get`: returns `JalaliDate|null`; accepts Gregorian `YYYY-MM-DD...` values or Jalali
  strings when `database_format = jalali`.
- `set`: accepts `JalaliDate`, `GregorianDate`, `DateTimeInterface`, flexible Jalali
  strings and integer timestamps; writes Gregorian `YYYY-MM-DD` or Jalali `YYYY-MM-DD`.
- `serialize`: returns the canonical Jalali string `YYYY-MM-DD`.

`JalaliDateTimeCast`:

- `get`: interprets stored Gregorian values in `jalali.timezone`; with
  `database_format = jalali` parses `yyyy-MM-dd HH:mm:ss` in the configured locale and
  timezone.
- `set`: accepts `JalaliDateTime`, `JalaliDate`, `DateTimeInterface`, flexible Jalali
  strings and integer timestamps; converts to `jalali.timezone` before writing.
- `serialize`: returns the canonical Jalali ISO string
  (`YYYY-MM-DDTHH:MM:SS[.ffffff]±HH:MM`).

`database_format = 'gregorian'` is the default and recommended setting: it keeps columns
indexable and compatible with SQL date functions. With `database_format = 'jalali'`,
Gregorian and Jalali values cannot be mixed in the same column without migration.

## Validation

Three rules and matching `Rule` macros are available:

```php
use Fallahalireza\Jalali\Laravel\Validation\{
    JalaliDateRule,
    JalaliDateTimeRule,
    JalaliFormatRule,
};
use Illuminate\Validation\Rule;

$validated = $request->validate([
    'birth_date' => ['required', new JalaliDateRule()],
    'meeting_at' => ['required', Rule::jalaliDateTime()],
    'exact_date' => ['required', Rule::jalaliFormat('yyyy/MM/dd')],
]);
```

| Rule | Macro | Accepts |
|---|---|---|
| `JalaliDateRule` | `Rule::jalaliDate()` | Flexible Jalali date: `YYYY-MM-DD`, `YYYY/MM/DD`, `YYYY.MM.DD` (Persian/Arabic digits accepted) |
| `JalaliDateTimeRule` | `Rule::jalaliDateTime()` | Flexible Jalali date-time, optionally with time, AM/PM marker and timezone offset |
| `JalaliFormatRule` | `Rule::jalaliFormat('yyyy/MM/dd', 'fa-IR')` | A date matching the strict pattern; locale is optional and defaults to the configured locale |

An invalid pattern in `JalaliFormatRule` throws `InvalidPatternException` (it is a
programming error, not a validation failure).

Validation messages are translatable through the package translation namespace
`jalali::validation`; publish them with `php artisan vendor:publish --tag=jalali-lang` to
customize. Available keys: `invalid_date`, `invalid_datetime`, `invalid_format` (the latter
receives `:format`).

## Blade component

```blade
<x-jalali-date :value="$post->publish_date" />
{{-- <time datetime="2024-03-20">1403/01/01</time> --}}

<x-jalali-date
    :value="$post->published_at"
    format="EEEE d MMMM yyyy"
    digits="persian"
    class="text-sm"
/>
{{-- <time class="text-sm" datetime="2024-03-20T12:30:00+03:30">چهارشنبه ۱ فروردین ۱۴۰۳</time> --}}
```

The component renders nothing for `null` or empty values. Its `datetime` attribute is
always a machine-readable Gregorian value: `YYYY-MM-DD` for dates and ISO 8601 with offset
for date-times. Props: `value`, `format`, `locale`, `digits`, plus any HTML attributes
merged onto the `<time>` element.

## Helper functions

```php
jalali_format($post->publish_date);                     // "1403/01/01"
jalali_format($post->published_at, 'yyyy/MM/dd HH:mm'); // "1403/01/01 12:30"
jalali_format($post->published_at, 'yyyy/MM/dd HH:mm', 'fa-IR', 'persian');
jalali_today();                                         // JalaliDate in configured timezone
jalali_now();                                           // JalaliDateTime in configured timezone
```

The helper is intentionally named `jalali_format()` so it does not collide with the
`jalali()` helper from `hekmatinasser/verta` or other packages.

`jalali_format()` accepts `JalaliDate`, `JalaliDateTime`, `GregorianDate`,
`DateTimeInterface` and flexible Jalali strings.

## Facade and manager

```php
use Fallahalireza\Jalali\Laravel\Facades\Jalali;

Jalali::now();
Jalali::today();
Jalali::parseDate('1403/01/01');
Jalali::parseDateTime('1403/01/01 12:30');
Jalali::isLeapYear(1403);
Jalali::daysInMonth(1403, 12);
Jalali::timezone();      // DateTimeZone
Jalali::locale();        // Locale
Jalali::digits();        // Digits
Jalali::weekStart();     // Weekday
Jalali::databaseFormat(); // "gregorian" or "jalali"
Jalali::toJalali($value); // JalaliDate|JalaliDateTime
Jalali::format($value, 'yyyy/MM/dd');
Jalali::formatDate($date, 'yyyy/MM/dd');
Jalali::formatDateTime($dateTime, 'yyyy/MM/dd HH:mm');
```

The facade resolves the `JalaliManager` singleton, which is also available directly via
`app(JalaliManager::class)`. If a PSR-20 `ClockInterface` is bound in the container, the
manager uses it for `today()` and `now()`.

## Query macros

Both `whereJalaliDate` and `whereJalaliBetween` are registered on Eloquent and query
builders. They convert Jalali bounds to Gregorian dates and apply `whereDate()`:

```php
Post::whereJalaliDate('publish_date', '1403/01/01')->get();
Post::whereJalaliDate('publish_date', '1403/01/01', '>=')->get();

Post::whereJalaliBetween('publish_date', '1403-01-01', '1403-01-31')->get();
Post::whereJalaliBetween(
    'publish_date',
    JalaliDate::of(1403, 1, 1),
    JalaliDate::of(1403, 1, 31),
    inclusive: false,
)->get();
```

`whereJalaliDate` signatures: `whereJalaliDate(string $column, JalaliDate|string $value, string $operator = '=')`.
`whereJalaliBetween` is inclusive by default; pass `inclusive: false` for a half-open
range.

## Translations

The package ships English and Persian validation messages under
`resources/lang/{en,fa}/validation.php`. They are loaded from the `jalali` namespace:

```php
__('jalali::validation.invalid_date');
```
