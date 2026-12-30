<?php

declare(strict_types=1);

namespace Alirezafallah\Jalali\Tests\Support\Models;

use Alirezafallah\Jalali\JalaliDate;
use Alirezafallah\Jalali\JalaliDateTime;
use Alirezafallah\Jalali\Laravel\Casts\JalaliDateCast;
use Alirezafallah\Jalali\Laravel\Casts\JalaliDateTimeCast;
use Illuminate\Database\Eloquent\Model;

/**
 * @property int $id
 * @property string $title
 * @property JalaliDate|null $jdate
 * @property JalaliDateTime|null $jdatetime
 */
final class CalendarEvent extends Model
{
    protected $table = 'calendar_events';

    protected $guarded = [];

    /**
     * @return array<string, class-string>
     */
    protected function casts(): array
    {
        return [
            'jdate' => JalaliDateCast::class,
            'jdatetime' => JalaliDateTimeCast::class,
        ];
    }
}
