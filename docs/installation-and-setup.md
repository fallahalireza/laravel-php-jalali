# Installation and setup

## Requirements

- PHP `^8.3` (tested on 8.3, 8.4 and 8.5)
- Laravel 11, 12 or 13 for the Laravel integration
  (`illuminate/contracts`, `database`, `support`, `validation` and `view`, all
  `^11.0|^12.0|^13.0`)
- Optional: `ext-intl` (ICU differential test and `IntlDateFormatter` interop),
  `nesbot/carbon` (Carbon interoperability)

## Install with Composer

```bash
composer require alirezafallah/laravel-php-jalali
```

Until the package is listed on Packagist, use a path repository:

```json
{
    "repositories": [
        { "type": "path", "url": "/srv/dev/packages/alirezafallah/laravel-php-jalali" }
    ],
    "require": {
        "alirezafallah/laravel-php-jalali": "*@dev"
    }
}
```

## Laravel auto-discovery

`Alirezafallah\Jalali\Laravel\JalaliServiceProvider` is registered through Laravel's
package discovery, and the `Jalali` facade alias points to
`Alirezafallah\Jalali\Laravel\Facades\Jalali`. No manual provider registration is needed.

Publish the configuration and translations if you want to edit them:

```bash
php artisan vendor:publish --tag=jalali-config
php artisan vendor:publish --tag=jalali-lang
```

## Configuration

The defaults live in `config/jalali.php`; every key can be set through the environment:

| Key | Env variable | Default | Allowed values |
|---|---|---|---|
| `timezone` | `JALALI_TIMEZONE` | `Asia/Tehran` | Any IANA timezone or fixed offset |
| `locale` | `JALALI_LOCALE` | `fa-IR` | `fa-IR`, `fa-AF`, `en` |
| `digits` | `JALALI_DIGITS` | `latin` | `latin`, `persian`, `arabic` |
| `week_start` | `JALALI_WEEK_START` | `saturday` | English weekday name |
| `database_format` | `JALALI_DATABASE_FORMAT` | `gregorian` | `gregorian`, `jalali` |

```php
// config/jalali.php
return [
    'timezone' => env('JALALI_TIMEZONE', 'Asia/Tehran'),
    'locale' => env('JALALI_LOCALE', 'fa-IR'),
    'digits' => env('JALALI_DIGITS', 'latin'),
    'week_start' => env('JALALI_WEEK_START', 'saturday'),
    'database_format' => env('JALALI_DATABASE_FORMAT', 'gregorian'),
];
```

`database_format` controls how the Eloquent casts store values: `gregorian` is
recommended (index-friendly `DATE`/`DATETIME` columns compatible with SQL date functions);
`jalali` stores `1403-01-01` / `1403-01-01 12:30:00` strings instead.

## Verify the installation

```php
use Alirezafallah\Jalali\JalaliDate;

echo JalaliDate::of(1403, 1, 1)->toGregorian()->toDateString(); // 2024-03-20
echo JalaliDate::fromGregorian(2024, 3, 20)->toJalaliString();    // 1403-01-01
```

The Laravel container should resolve the manager:

```php
use Alirezafallah\Jalali\Laravel\JalaliManager;

$manager = app(JalaliManager::class);
$manager->today()->toJalaliString();
```

Next: [Usage](usage.md).
