<?php

namespace Controllers\Camera\Param;

use Exception;

class Device
{
    /**
     *  Check that device/URL is valid
     */
    public static function check(string $url, bool $required = true): void
    {
        if (!$required && empty($url)) {
            return;
        }

        /**
         *  Check that device/URL is not empty
         */
        if (empty($url)) {
            throw new Exception(__('Device or URL is required'));
        }

        /**
         *  Check that URL starts with http(s)://, rtsp:// or /dev/video
         */
        if (!preg_match('#(^https?://|^rtsp://|^/dev/video)#', $url)) {
            throw new Exception(__('Device or URL must start with <b>http(s)://</b>, <b>rtsp://</b> or <b>/dev/video</b>'));
        }

        /**
         *  Check that URL does not contain invalid characters
         */
        if (str_contains($url, "'") || str_contains($url, '"') || str_contains($url, "\\") || str_contains($url, '<') || str_contains($url, '>')) {
            throw new Exception(__('Device or URL contains invalid characters'));
        }

        // No whitespace or control characters (e.g. line breaks, which would inject directives in the motion configuration)
        if (preg_match('/[\s\x00-\x1F\x7F]/', $url)) {
            throw new Exception(__('Device or URL contains invalid characters'));
        }

        // A device must be a /dev/videoX device (e.g. prevents /dev/video/../../etc/passwd)
        if (str_starts_with($url, '/dev/video') and !preg_match('#^/dev/video[0-9]+$#', $url)) {
            throw new Exception(__('Device or URL contains invalid characters'));
        }
    }
}
