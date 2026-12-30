<?php

declare(strict_types=1);

namespace Fallahalireza\Jalali\Tests\Support\Models;

use Fallahalireza\Jalali\JalaliDate;
use Fallahalireza\Jalali\JalaliDateTime;
use Fallahalireza\Jalali\Laravel\Casts\JalaliDateCast;
use Fallahalireza\Jalali\Laravel\Casts\JalaliDateTimeCast;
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
