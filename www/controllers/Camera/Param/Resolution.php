<?php

namespace Controllers\Camera\Param;

use Exception;

class Resolution
{
    /**
     *  Common resolutions proposed in the camera add / edit form (any other resolution can be typed by the user)
     */
    public const COMMON = [
        '16/9' => [
            '640x360'   => '640x360 (360p)',
            '854x480'   => '854x480 (480p)',
            '960x540'   => '960x540 (540p)',
            '1024x576'  => '1024x576 (576p)',
            '1280x720'  => '1280x720 (720p)',
            '1920x1080' => '1920x1080 (1080p)',
            '2560x1440' => '2560x1440 (1440p)',
            '3840x2160' => '3840x2160 (2160p)',
            '5120x2880' => '5120x2880 (2880p)',
            '7680x4320' => '7680x4320 (4320p)'
        ],
        '4/3' => [
            '640x480'   => '640x480',
            '800x600'   => '800x600',
            '960x720'   => '960x720',
            '1024x768'  => '1024x768',
            '1152x864'  => '1152x864',
            '1280x960'  => '1280x960',
            '1400x1050' => '1400x1050',
            '1440x1080' => '1440x1080',
            '1600x1200' => '1600x1200',
            '1856x1392' => '1856x1392',
            '1920x1440' => '1920x1440',
            '2048x1536' => '2048x1536'
        ]
    ];

    /**
     *  Check that resolution is valid
     */
    public static function check(string $resolution): void
    {
        /**
         *  Check that resolution is not empty
         */
        if (empty($resolution)) {
            throw new Exception(__('Resolution is required'));
        }

        /**
         *  Check that resolution is valid: width and height, from 2 to 5 digits each
         *  Same condition as isResolution() (js/events/camera/edit.js)
         */
        if (!preg_match('#^[1-9][0-9]{1,4}x[1-9][0-9]{1,4}$#D', $resolution)) {
            throw new Exception(__('Specified resolution is invalid'));
        }
    }
}
