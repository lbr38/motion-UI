<?php

namespace Controllers\Camera\Param;

use Exception;

class TimelapseInterval
{
    /**
     *  Check that timelapse interval is valid
     */
    public static function check(string $interval): void
    {
        if (!array_key_exists($interval, \Controllers\Camera\Timelapse::getIntervals())) {
            throw new Exception(__('Timelapse interval is invalid'));
        }
    }
}
