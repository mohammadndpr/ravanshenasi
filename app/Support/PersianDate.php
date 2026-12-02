<?php

namespace App\Support;

use Carbon\Carbon;
use IntlCalendar;
use IntlDateFormatter;
use InvalidArgumentException;

class PersianDate
{
    public static function parse(string $value): Carbon
    {
        $value = strtr(trim($value), ['۰'=>'0', '۱'=>'1', '۲'=>'2', '۳'=>'3', '۴'=>'4', '۵'=>'5', '۶'=>'6', '۷'=>'7', '۸'=>'8', '۹'=>'9', '٠'=>'0', '١'=>'1', '٢'=>'2', '٣'=>'3', '٤'=>'4', '٥'=>'5', '٦'=>'6', '٧'=>'7', '٨'=>'8', '٩'=>'9']);
        if (! preg_match('~^(\d{4})[/-](\d{1,2})[/-](\d{1,2})$~', $value, $parts)) {
            throw new InvalidArgumentException('تاریخ شمسی را به صورت ۱۴۰۵/۰۹/۱۱ وارد کنید.');
        }
        [$year, $month, $day] = [(int) $parts[1], (int) $parts[2], (int) $parts[3]];
        if ($year < 1300 || $year > 1500 || $month < 1 || $month > 12 || $day < 1 || $day > 31) {
            throw new InvalidArgumentException('تاریخ شمسی معتبر نیست.');
        }
        $calendar = self::calendar();
        $calendar->clear();
        $calendar->setLenient(false);
        $calendar->set($year, $month - 1, $day, 0, 0, 0);
        $millis = $calendar->getTime();
        if ($millis === false) {
            throw new InvalidArgumentException('تاریخ شمسی معتبر نیست.');
        }
        return Carbon::createFromTimestamp($millis / 1000, config('app.timezone'))->startOfDay();
    }

    public static function format(Carbon $date): string
    {
        $formatter = new IntlDateFormatter('en_US@calendar=persian', IntlDateFormatter::NONE, IntlDateFormatter::NONE, config('app.timezone'), IntlDateFormatter::TRADITIONAL, 'yyyy/MM/dd');
        $formatted = $formatter->format($date);
        if ($formatted === false) {
            throw new InvalidArgumentException('امکان نمایش تاریخ وجود ندارد.');
        }
        return $formatted;
    }

    public static function monthStart(Carbon $date): Carbon
    {
        $calendar = self::calendar();
        $calendar->setTime($date->getTimestamp() * 1000);
        $calendar->set(IntlCalendar::FIELD_DAY_OF_MONTH, 1);
        return Carbon::createFromTimestamp($calendar->getTime() / 1000, config('app.timezone'))->startOfDay();
    }

    public static function nextMonthStart(Carbon $date): Carbon
    {
        $calendar = self::calendar();
        $calendar->setTime(self::monthStart($date)->getTimestamp() * 1000);
        $calendar->add(IntlCalendar::FIELD_MONTH, 1);
        return Carbon::createFromTimestamp($calendar->getTime() / 1000, config('app.timezone'))->startOfDay();
    }

    private static function calendar(): IntlCalendar
    {
        return IntlCalendar::createInstance(config('app.timezone'), 'en_US@calendar=persian');
    }
}
