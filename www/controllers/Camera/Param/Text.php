<?php

namespace Controllers\Camera\Param;

use Exception;

class Text
{
    /**
     *  Check that an overlay text (text-left, text-right, timestamp-left, timestamp-right) is valid
     *  The text is written in the motion configuration file: line breaks and control characters are not allowed
     */
    public static function check(string $text): void
    {
        if (preg_match('/[\x00-\x1F\x7F]/', $text)) {
            throw new Exception(__('Text contains invalid characters'));
        }
    }
}
