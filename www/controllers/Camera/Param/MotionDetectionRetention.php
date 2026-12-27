<?php

namespace Controllers\Camera\Param;

use Exception;

class MotionDetectionRetention
{
    /**
     *  Check that events medias retention is a valid number of days
     */
    public static function check(string $retention): void
    {
        if (!preg_match('/^[1-9][0-9]{0,4}$/D', $retention)) {
            throw new Exception(__('Events medias retention is invalid'));
        }
    }
}
