<?php

namespace Controllers\Camera\Param;

use Exception;

class OnvifPort
{
    /**
     *  Check that port is valid
     */
    public static function check(string $port): void
    {
        if (empty($port)) {
            return;
        }

        if (!ctype_digit($port) or $port < 0 or $port > 65535) {
            throw new Exception(__('Onvif port is invalid'));
        }
    }
}
