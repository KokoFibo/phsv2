<?php

namespace App\Services;

use Carbon\CarbonInterface;
use Overtrue\ChineseCalendar\Calendar;

class Lunar
{
    /** e.g. 西元二〇二三年歲次癸卯二月初五日 — lunar date for a solar (Gregorian) date. */
    public static function format(?CarbonInterface $date): string
    {
        if ($date === null) {
            return '';
        }

        try {
            $c = (new Calendar())->solar((int) $date->year, (int) $date->month, (int) $date->day);

            return '西元'.($c['lunar_year_chinese'] ?? '').'年歲次'.($c['ganzhi_year'] ?? '')
                .($c['lunar_month_chinese'] ?? '').($c['lunar_day_chinese'] ?? '').'日';
        } catch (\Throwable) {
            return '';
        }
    }
}
