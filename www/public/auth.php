<?php
/**
 *  Requests authorization, called by nginx (auth_request) before serving the camera streams, the motion media files,
 *  the timelapse pictures, the remote image cameras pictures, the websocket server, the monitoring files and the go2rtc web interface
 *  Responds with an empty body and the HTTP code expected by nginx: 204 (allowed), 401 (not authenticated) or 403 (not allowed)
 *  The original request URI is sent by nginx in the ORIGINAL_URI parameter
 */

define('ROOT', dirname(__FILE__, 2));

require_once(ROOT . '/controllers/Autoloader.php');

try {
    new \Controllers\Autoloader('auth');

    // Without the original URI (e.g. direct access to this file), nothing can be authorized
    if (empty($_SERVER['ORIGINAL_URI'])) {
        http_response_code(\Controllers\App\Auth::FORBIDDEN);
        exit;
    }

    http_response_code(\Controllers\App\Auth::check($_SERVER['ORIGINAL_URI']));
} catch (Throwable $e) {
    // Deny on any error
    http_response_code(\Controllers\App\Auth::FORBIDDEN);
}

exit;
