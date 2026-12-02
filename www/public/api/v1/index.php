<?php

define("ROOT", dirname(__FILE__, 4));

/**
 *  Header
 *  No CORS headers: the API is only used locally by the motion event scripts, it must not be reachable from a browser on another origin
 */
header("Content-Type: application/json; charset=UTF-8");

require_once(ROOT . '/controllers/Autoloader.php');
require_once(ROOT . '/controllers/Api/Api.php');

new \Controllers\Autoloader('api');

/**
 *  Call and execute main API controller
 */
$myapi = new \Controllers\Api\Api();
$myapi->run();

exit;
