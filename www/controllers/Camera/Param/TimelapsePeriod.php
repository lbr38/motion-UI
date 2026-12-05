<?php

namespace Controllers\Camera\Param;

use Controllers\Utils\Validate;
use Exception;

class TimelapsePeriod
{
    /**
     *  Check that timelapse capture period is valid: all day, or a time slot with its start and end times
     */
    public static function check(string $period, string $start, string $end): void
    {
        if ($period !== 'all-day' and $period !== 'time-slot') {
            throw new Exception(__('Timelapse capture period is invalid'));
        }

        // The times are ignored when capturing all day
        if ($period === 'all-day') {
            return;
        }

        if (!Validate::isDate($start, 'H:i') or !Validate::isDate($end, 'H:i')) {
            throw new Exception(__('Timelapse start and end times are required'));
        }

        if ($start === $end) {
            throw new Exception(__('Timelapse start and end times must be different'));
        }
    }
}
