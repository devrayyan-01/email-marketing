<?php

declare(strict_types=1);

namespace App\Automation;

use Carbon\CarbonImmutable;
use DateTimeZone;

final class Schedule
{
    public static function nextOpen(CarbonImmutable $utc, object $flow, ?string $timezone): CarbonImmutable
    {
        $zone = self::zone($timezone);
        $local = $utc->setTimezone($zone);
        if (!$flow->working_hours_only && $flow->weekends_allowed) return $utc;
        for ($day = 0; $day < 370; $day++) {
            if ($flow->weekends_allowed || $local->isWeekday()) {
                if (!$flow->working_hours_only) return $local->utc();
                $start = $local->setTimeFromTimeString($flow->workday_start);
                $end = $local->setTimeFromTimeString($flow->workday_end);
                if ($local->lt($start)) return $start->utc();
                if ($local->lt($end)) return $local->utc();
            }
            $local = $local->addDay()->startOfDay();
        }
        return $utc;
    }

    public static function wait(CarbonImmutable $from, int $minutes, bool $workingDays, object $flow, ?string $timezone): CarbonImmutable
    {
        if (!$workingDays) return self::nextOpen($from->addMinutes($minutes),$flow,$timezone);
        $local = self::nextOpen($from,$flow,$timezone)->setTimezone(self::zone($timezone));
        $remaining = $minutes;
        // A working-day wait counts open minutes. For an unrestricted day, use 24 hours.
        for ($day = 0; $day < 370 && $remaining > 0; $day++) {
            $end = $flow->working_hours_only ? $local->setTimeFromTimeString($flow->workday_end) : $local->endOfDay()->addSecond();
            $available = max(0,$local->diffInMinutes($end,false));
            if ($available >= $remaining) return $local->addMinutes($remaining)->utc();
            $remaining -= $available;
            $local = self::nextOpen($local->addDay()->startOfDay()->utc(),$flow,$timezone)->setTimezone(self::zone($timezone));
        }
        return $local->utc();
    }

    private static function zone(?string $timezone): DateTimeZone
    {
        try { return new DateTimeZone($timezone ?: 'UTC'); }
        catch (\Throwable) { return new DateTimeZone('UTC'); }
    }
}
