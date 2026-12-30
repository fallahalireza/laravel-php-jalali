# alirezafallah/laravel-php-jalali

پکیج مدرن، تغییرناپذیر (Immutable) و مبتنی بر مشخصات برای **تاریخ شمسی (هجری خورشیدی)** در PHP 8.3+
همراه با یکپارچگی اختیاری و کامل با Laravel 11–13 — و همچنین یک مشخصهٔ مستقل از زبان،
تست‌های هم‌خوانی (Conformance) مشترک و پیاده‌سازی‌های آمادهٔ Go و Rust که همگی همان
تست‌ها را پاس می‌کنند.

<p dir="rtl"><a href="README.md">English documentation</a></p>

## ویژگی‌ها

- **درستی اثبات‌شده:** الگوریتم Borkowski با جدول سال‌های کبیسه؛ دقیق برای سال‌های **-61 تا 3177**.
  تست تطبیقی روزبه‌روز با تقویم فارسی ICU (۱۳۰۰ تا ۱۵۰۰) و دو کتابخانهٔ شناخته‌شدهٔ PHP
  (`morilog/jalali` و `hekmatinasser/verta`، بازهٔ ۱۳۹۰ تا ۱۴۵۰) + تست‌های مبتنی بر ویژگی
  (Property-based) + تست رفت‌وبرگشت کامل هر ۱٫۱۸ میلیون روز بازهٔ پشتیبانی‌شده.
- **بدون وابستگی اجباری:** هسته فقط به PHP 8.3+ و `psr/clock` نیاز دارد. Laravel، Carbon و
  `ext-intl` اختیاری هستند.
- **شیءهای مقداری تغییرناپذیر:** `JalaliDate`، `JalaliDateTime`، `GregorianDate`، `Period`،
  `DateRange`، با `strict_types`، enumها و Exceptionهای اختصاصی.
- **معنای صریح عملیات:** `addMonths()` و `addYears()` حالت `MonthOverflow` دارند
  (`Clamp` یا `Overflow`)؛ `startOfWeek()` به‌صورت پیش‌فرض شنبه است؛ همهٔ اختلاف‌ها علامت‌دار و
  مستند هستند.
- **مدل زمانی درست:** تفکیک «تاریخ مدنی» از «لحظهٔ دقیق»؛ در شکاف DST زمان به جلو منتقل می‌شود،
  در تکرار DST لحظهٔ دقیق حفظ می‌شود و مقایسه‌ها بر اساس لحظه انجام می‌شوند.
- **قالب‌بندی و تجزیهٔ غنی:** الگوهای ICU-مانند، نام ماه و روز هفتهٔ محلی، ارقام فارسی/عربی/لاتین،
  متن داخل کوتیشن، تجزیهٔ سخت‌گیرانه با الگو و نرمال‌سازی ورودی. زبان‌ها: `fa-IR`، `fa-AF`
  (نام ماه‌های افغانستان) و `en`.
- **امکانات فارسی:** تاریخ به حروف (`بیست و یکم فروردین هزار و چهارصد و سه`)، تبدیل عدد به حروف
  فارسی و اختلاف زمانی انسانی (`۲ روز پیش`).
- **یکپارچگی لاراول:** Castهای Eloquent، Ruleهای اعتبارسنجی با پیام فارسی، کامپوننت Blade
  `<x-jalali-date>`، هلپر `jalali_format()`، Facade، Query Macroها و فایل تنظیمات.
- **کیفیت اثبات‌شده:** PHPStan سطح max (Larastan)، Laravel Pint، Pest، تست‌های تطبیقی ICU و
  رقبا، مجموعه تست مشترک Conformance و بنچمارک.

## پیش‌نیازها

- PHP `^8.3` (تست‌شده روی 8.3، 8.4 و 8.5)
- Laravel 11، 12 یا 13 برای لایهٔ اختیاری لاراول (`illuminate/support ^11|^12|^13`)

## نصب

```bash
composer require alirezafallah/laravel-php-jalali
```

تا پیش از انتشار روی Packagist، در پروژهٔ خود از Path Repository استفاده کنید:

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

## استفادهٔ هسته

```php
use Alirezafallah\Jalali\JalaliDate;
use Alirezafallah\Jalali\JalaliDateTime;
use Alirezafallah\Jalali\MonthOverflow;

// ساخت مقدار
$date = JalaliDate::of(1403, 1, 1);                 // 1403-01-01
$date = JalaliDate::fromGregorian(2024, 3, 20);     // همان تاریخ
$date = JalaliDate::fromDateTime(Carbon::now());    // تاریخ در منطقهٔ زمانی Carbon
$date = JalaliDate::fromInstant($utcInstant, 'Asia/Tehran');
$date = JalaliDate::today();                        // با پشتیبانی از PSR-20 ClockInterface
$date = JalaliDate::parse('۱۴۰۳/۰۱/۰۱');            // تجزیهٔ انعطاف‌پذیر + نرمال‌سازی ارقام
$date = JalaliDate::fromFormat('چهارشنبه ۱ فروردین ۱۴۰۳', 'EEEE d MMMM yyyy', 'fa-IR');

// تبدیل
$date->toGregorian()->toDateString();               // "2024-03-20"
$date->toDateTimeImmutable('Asia/Tehran');          // 2024-03-20 00:00:00 +03:30
$date->toJalaliString();                            // "1403-01-01"
(string) $date;                                     // "1403-01-01"

// اطلاعات تقویمی
$date->isLeapYear();                                // true
$date->daysInMonth();                               // 31
$date->weekday();                                   // Weekday::Wednesday
$date->dayOfYear();                                 // 1
$date->weekOfYear();                                // 1 (شروع هفته: شنبه)

// قالب‌بندی
$date->format('yyyy/MM/dd');                        // "1403/01/01"
$date->format('EEEE d MMMM yyyy', 'fa-IR', 'persian'); // "چهارشنبه ۱ فروردین ۱۴۰۳"
$date->format('EEEE d MMMM yyyy', 'fa-AF', 'persian'); // "چهارشنبه ۱ حمل ۱۴۰۳"
$date->toPersianString();                           // "۱۴۰۳/۰۱/۰۱"
$date->toLongString();                              // "یکم فروردین هزار و چهارصد و سه"

// محاسبات (تغییرناپذیر، با حالت سرریز صریح)
JalaliDate::of(1403, 6, 31)->addMonths(1)->toJalaliString();                          // "1403-07-30" (Clamp)
JalaliDate::of(1403, 6, 31)->addMonths(1, MonthOverflow::Overflow)->toJalaliString(); // "1403-08-01"
JalaliDate::of(1403, 12, 30)->addYears(1)->toJalaliString();                          // "1404-12-29"
JalaliDate::of(1403, 1, 1)->startOfWeek()->toJalaliString();                          // "1402-12-26"

// اختلاف‌ها (علامت‌دار: اگر مقدار دیگر دیرتر باشد مثبت است)
$a = JalaliDate::of(1403, 1, 1);
$b = JalaliDate::of(1403, 1, 11);
$a->diffInDays($b);                                 // 10
$a->diffInMonths(JalaliDate::of(1403, 2, 1));       // 1
$a->diff($b);                                       // Period(0y 0m 10d)
$a->diffForHumans($b);                              // "۱ هفته پیش"
$a->diffForHumans($b, 'en', true);                  // "1 week"

// پیمایش
foreach (JalaliDate::of(1403, 12, 29)->until(JalaliDate::of(1404, 1, 2)) as $day) {
    echo $day;                                      // 1403-12-29, 1403-12-30, 1404-01-01, 1404-01-02
}
```

### تاریخ و زمان و منطقهٔ زمانی

```php
use Alirezafallah\Jalali\JalaliDateTime;

$dt = JalaliDateTime::of(1403, 1, 1, 12, 30, 45, 123456, 'Asia/Tehran');
$dt->toJalaliString();                               // "1403-01-01T12:30:45.123456+03:30"
$dt->timestamp();                                    // Unix timestamp لحظهٔ دقیق
$dt->toDateTimeImmutable()->format(DATE_ATOM);       // "2024-03-20T12:30:45+03:30"
$dt->withTimezone('UTC')->toJalaliString();          // "1403-01-01T09:00:45.123456+00:00"

$parsed = JalaliDateTime::parse('1403-01-01T12:30:45+03:30');
$parsed->equals($dt);                                // true (مقایسه بر اساس لحظه)

// محاسبهٔ تقویمی ساعت دیواری را حفظ می‌کند؛ محاسبهٔ سپری‌شده روی لحظه کار می‌کند
$beforeDst = JalaliDateTime::of(1400, 1, 1, 23, 30, 0, 0, 'Asia/Tehran');
$beforeDst->addHours(1)->toJalaliString();           // "1400-01-02T01:30:00+04:30" (پرش DST)
$beforeDst->addDays(1)->toJalaliString();            // "1400-01-02T23:30:00+04:30"

// زمان‌های ناموجود در شکاف DST به جلو منتقل می‌شوند
JalaliDateTime::of(1400, 1, 2, 0, 30, 0, 0, 'Asia/Tehran')->hour; // 1
```

### عدد به حروف فارسی

```php
use Alirezafallah\Jalali\Formatting\PersianNumberToWords;

PersianNumberToWords::convert(1403);        // "هزار و چهارصد و سه"
PersianNumberToWords::convert(1403, true);  // "هزار و چهارصد و سوم"
PersianNumberToWords::convert(21, true);    // "بیست و یکم"
```

## یکپارچگی لاراول

لایهٔ لاراول به‌صورت خودکار شناسایی (Auto-discovery) می‌شود. برای انتشار تنظیمات و ترجمه‌ها:

```bash
php artisan vendor:publish --tag=jalali-config
php artisan vendor:publish --tag=jalali-lang
```

```php
// config/jalali.php
return [
    'timezone' => 'Asia/Tehran',
    'locale' => 'fa-IR',
    'digits' => 'latin',          // "latin" | "persian" | "arabic"
    'week_start' => 'saturday',
    'database_format' => 'gregorian', // "gregorian" (پیشنهادی) | "jalali"
];
```

### Castهای Eloquent

```php
use Alirezafallah\Jalali\Laravel\Casts\JalaliDateCast;
use Alirezafallah\Jalali\Laravel\Casts\JalaliDateTimeCast;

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

$post->publish_date = JalaliDate::of(1403, 1, 1);       // ذخیره به‌صورت "2024-03-20"
$post->published_at = JalaliDateTime::of(1403, 1, 1, 12, 30, 0, 0, 'Asia/Tehran');
$post->refresh()->publish_date;                         // JalaliDate(1403, 1, 1)
$post->toArray()['publish_date'];                       // "1403-01-01"
```

با `database_format => 'jalali'` مقادیر به‌صورت `1403-01-01` و `1403-01-01 12:30:00` ذخیره
می‌شوند. ذخیره به‌صورت Gregorian پیشنهاد می‌شود چون با ایندکس و توابع تاریخ SQL سازگار است.

### اعتبارسنجی

```php
use Alirezafallah\Jalali\Laravel\Validation\JalaliDateRule;
use Alirezafallah\Jalali\Laravel\Validation\JalaliDateTimeRule;
use Alirezafallah\Jalali\Laravel\Validation\JalaliFormatRule;
use Illuminate\Validation\Rule;

$request->validate([
    'birth_date' => ['required', new JalaliDateRule()],          // یا Rule::jalaliDate()
    'meeting_at' => ['required', Rule::jalaliDateTime()],
    'exact_date' => ['required', Rule::jalaliFormat('yyyy/MM/dd')],
]);
```

پیام‌ها فارسی و انگلیسی هستند و از `:attribute` و `:format` پشتیبانی می‌کنند.

### کامپوننت Blade

```blade
<x-jalali-date :value="$post->publish_date" />
{{-- <time datetime="2024-03-20">1403/01/01</time> --}}

<x-jalali-date :value="$post->published_at" format="EEEE d MMMM yyyy" digits="persian" class="text-sm" />
{{-- <time class="text-sm" datetime="2024-03-20T12:30:00+03:30">چهارشنبه ۱ فروردین ۱۴۰۳</time> --}}
```

### هلپر، Facade و Query Macroها

```php
use Alirezafallah\Jalali\Laravel\Facades\Jalali;

jalali_format($post->publish_date);                       // "1403/01/01"
jalali_format($post->published_at, 'yyyy/MM/dd HH:mm');   // "1403/01/01 12:30"
jalali_today();                                           // JalaliDate
jalali_now();                                             // JalaliDateTime

Jalali::now();
Jalali::parseDate('1403/01/01');
Jalali::isLeapYear(1403);

// Query Macroها بازهٔ شمسی را پیش از کوئری به Gregorian تبدیل می‌کنند
Post::whereJalaliDate('publish_date', '1403/01/01')->get();
Post::whereJalaliBetween('publish_date', '1403-01-01', '1403-01-31')->get();
Post::whereJalaliBetween('publish_date', '1403-01-01', '1403-01-31', inclusive: false)->get();
```

> نام هلپر عمداً `jalali_format()` است (نه `jalali()`) تا با هلپر سراسری پکیج‌های دیگر
> مثل `hekmatinasser/jalali` تداخل نداشته باشد.

## زبان‌ها و ارقام

| زبان | ماه‌ها | ارقام | توضیح |
|---|---|---|---|
| `fa-IR` | فروردین … اسفند | پیش‌فرض دادهٔ زبان: فارسی | تقویم هجری خورشیدی ایران |
| `fa-AF` | حمل … حوت | فارسی | نام ماه‌های افغانستان |
| `en` | Farvardin … Esfand | لاتین | نام‌های ترنسلیت‌شده |

`Digits::Latin`، `Digits::Persian` و `Digits::ArabicIndic` ارقام خروجی را کنترل می‌کنند و
`Digits::normalize()` ارقام فارسی/عربی را به ASCII تبدیل می‌کند. قالب‌بندی به‌صورت پیش‌فرض
از ارقام لاتین استفاده می‌کند مگر اینکه سبک ارقام را مشخص کنید یا `jalali.digits` را تنظیم کنید.

## چرا یک پکیج دیگر؟

| | این پکیج | morilog/jalali | hekmatinasser/verta |
|---|---|---|---|
| بازهٔ پشتیبانی (تأییدشده) | -61 … 3177 | محدودیت‌های چرخهٔ ۳۳ساله/باگ‌های مرزی | باگ‌های منطقهٔ زمانی/یک‌روزه |
| شیءهای تغییرناپذیر | ✅ | ❌ | ❌ |
| حالت صریح سرریز ماه | ✅ Clamp / Overflow | ❌ | ❌ |
| تفکیک تاریخ مدنی از لحظه | ✅ | ❌ | ❌ |
| مدیریت شکاف/تکرار DST | ✅ | ❌ | ❌ |
| نام ماه‌های افغانستان (`fa-AF`) | ✅ | ❌ | ❌ |
| Cast، Rule، Blade و Scope لاراول | ✅ داخلی | ناقص | ناقص |
| بدون وابستگی اجباری در هسته | ✅ | ❌ | ❌ |
| مشخصه و تست‌های مشترک چندزبانه | ✅ | ❌ | ❌ |
| تست تطبیقی با ICU و رقبا | ✅ | — | — |
| تداخل هلپر سراسری `jalali()` | ندارد (`jalali_format`) | `jdate`/`jstr` | `jalali()` دارد |

اعداد بنچمارک در [docs/benchmarks.md](docs/benchmarks.md) آمده است (خلاصه: تبدیل و قالب‌بندی
هسته چندین برابر سریع‌تر از morilog/jalali و حدود یک مرتبهٔ بزرگی سریع‌تر از verta در
بنچمارک میکروی همراه پکیج است).

## پکیج‌های چندزبانه (PHP / Go / Rust)

قواعد تقویم، الگوهای قالب‌بندی، قواعد تجزیه، دادهٔ زبان‌ها و تست‌های هم‌خوانی به‌صورت مستقل
از PHP در [`spec/SPEC.md`](spec/SPEC.md) تعریف شده‌اند. پکیج جلالی به‌صورت سه پکیج مستقل
لاراولی وجود دارد که همگی تست‌های مشترک `spec/conformance/v1/` را پاس می‌کنند:

- **PHP / Laravel PHP** — `alirezafallah/laravel-php-jalali` (همین مخزن).
- **Go / Laravel Go** — `alirezafallah/laravel-go-jalali`
  (`github.com/alirezafallah/laravel-go-jalali`).
- **Rust / Laravel Rust** — `alirezafallah/laravel-rust-jalali`
  (crate `laravel-rust-jalali`).

## کیفیت و توسعه

```bash
composer test        # Pest: تست‌های واحد، ویژگی، تطبیقی، Conformance و لاراول
composer analyse     # PHPStan سطح max (Larastan)
composer lint        # Pint --test
composer format      # Pint
composer bench       # PHPBench در مقایسه با morilog/jalali و verta
composer vectors     # تولید مجدد داده‌ها و تست‌های spec (برای نگهدارندگان)
```

مجموعه تست PHP در حال حاضر بیش از ۱۷۰ تست و بیش از ۳۴٬۵۰۰ assertion دارد و روی PHP 8.3،
8.4 و 8.5 (و ماتریس Laravel 11–13 در CI) اجرا می‌شود.

## مستندات

- [English](README.md)
- [مشخصهٔ فنی (Spec)](spec/SPEC.md)
- [بنچمارک‌ها](docs/benchmarks.md)
- [راهنمای مهاجرت](docs/migration.md)
- [تغییرات](CHANGELOG.md)

## لایسنس

MIT © علیرضا فلاح
