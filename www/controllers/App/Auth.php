<?php

namespace Controllers\App;

/**
 *  Authorization of the requests to the resources served by nginx without PHP: camera streams (go2rtc), motion media files,
 *  timelapse pictures, remote image cameras pictures, motion-UI websocket server, monitoring files and go2rtc web interface
 *  Called by nginx (auth_request) before serving them, see public/auth.php
 */
class Auth
{
    public const ALLOWED = 204;
    public const UNAUTHENTICATED = 401;
    public const FORBIDDEN = 403;

    /**
     *  Check that the current user is allowed to access the specified URI (original request URI, with query string)
     *  Return the HTTP code expected by nginx: 2xx (allowed), 401 (not authenticated) or 403 (not allowed)
     */
    public static function check(string $requestUri): int
    {
        if (!Session::check()) {
            return self::UNAUTHENTICATED;
        }

        $path  = parse_url($requestUri, PHP_URL_PATH);
        $query = parse_url($requestUri, PHP_URL_QUERY) ?? '';

        if (empty($path)) {
            return self::FORBIDDEN;
        }

        /**
         *  The raw URI is checked while nginx serves the normalized URI: refuse everything that nginx could normalize
         *  differently (dot segments, multiple slashes, backslashes, null bytes), so that both are the same
         *  e.g. /media/camera-1/../camera-2/file.mkv
         */
        $path = rawurldecode($path);

        if (preg_match('#(^|/)\.{1,2}(/|$)|//|\\\\|\x00#', $path)) {
            return self::FORBIDDEN;
        }

        /**
         *  Camera streams (go2rtc): the source must be one of the motion-UI cameras streams (camera_<id>), which also
         *  prevents creating go2rtc streams from arbitrary sources through the API
         */
        if (in_array($path, ['/api/ws', '/api/stream.mjpeg', '/api/stream.mp4'], true)) {
            $sources = self::getQueryParam($query, 'src');

            if (count($sources) !== 1 or !preg_match('/^camera_([0-9]+)$/', $sources[0], $matches)) {
                return self::FORBIDDEN;
            }

            return self::cameraAccess((int) $matches[1]);
        }

        /**
         *  Motion media files, timelapse pictures and remote image cameras pictures: they are stored in a camera-<id> directory
         */
        if (preg_match('#^/(media|timelapse|remote-image)/#', $path)) {
            if (preg_match('#^/(media|timelapse|remote-image)/camera-([0-9]+)/#', $path, $matches)) {
                return self::cameraAccess((int) $matches[2]);
            }

            // Files outside of a camera directory are only available to administrators
            return IS_ADMIN ? self::ALLOWED : self::FORBIDDEN;
        }

        /**
         *  Go2rtc web interface and API: administrators only, as it gives full control over go2rtc (including command execution)
         */
        if (str_starts_with($path, '/go2rtc/')) {
            return IS_ADMIN ? self::ALLOWED : self::FORBIDDEN;
        }

        /**
         *  Motion-UI websocket server and monitoring files (CPU usage displayed in the top bar): authenticated users
         */
        if ($path === '/ws' or str_starts_with($path, '/resources/monitoring/')) {
            return self::ALLOWED;
        }

        return self::FORBIDDEN;
    }

    /**
     *  Return ALLOWED if the current user is allowed to access the specified camera, FORBIDDEN otherwise
     */
    private static function cameraAccess(int $cameraId): int
    {
        $permissionController = new \Controllers\User\Permission();

        return $permissionController->hasCameraAccess($cameraId) ? self::ALLOWED : self::FORBIDDEN;
    }

    /**
     *  Return all the values of the specified parameter from a raw query string
     *  The query string is parsed manually because PHP keeps the last value of a repeated parameter while go2rtc
     *  (Go) uses the first one: all values are returned so that a repeated parameter can be refused
     */
    private static function getQueryParam(string $query, string $name): array
    {
        $values = [];

        foreach (explode('&', $query) as $param) {
            [$key, $value] = array_pad(explode('=', $param, 2), 2, '');

            if (urldecode($key) === $name) {
                $values[] = urldecode($value);
            }
        }

        return $values;
    }
}
