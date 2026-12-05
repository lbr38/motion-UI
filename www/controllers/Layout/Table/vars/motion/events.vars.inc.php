<?php
use Controllers\Utils\Validate;

$mymotionEvent = new \Controllers\Motion\Event();
$mycamera = new \Controllers\Camera\Camera();
$mypermission = new \Controllers\User\Permission();
$reloadableTableOffset = 0;

// Get date from cookies if there are (valid and not in the future), else set today's date
if (empty($_COOKIE['event-date']) or !Validate::isDate($_COOKIE['event-date']) or $_COOKIE['event-date'] >= DATE_YMD) {
    $eventDate = DATE_YMD;
    $eventDateTitle = __('TODAY');
} else {
    $eventDate = $_COOKIE['event-date'];
    // Day of the week, translated for the alert and autostart configuration panels (e.g. MONDAY)
    $eventDateTitle = __(strtoupper(date('l', strtotime($eventDate)))) . ' ' . $eventDate;
}

// If there are cameras filter in cookies, get them as an array of integers (the cookie is user controlled)
$camerasFilter = [];

if (!empty($_COOKIE['tmp/events-filter-cameras']) and is_string($_COOKIE['tmp/events-filter-cameras'])) {
    $camerasFilter = array_values(array_filter(array_map('intval', explode(',', $_COOKIE['tmp/events-filter-cameras']))));
}

// Get the cameras whose events can be printed: all the cameras having events on this date for an admin (even the cameras that have been deleted since),
// else only the cameras the user is allowed to access, so that the events of the other cameras are not counted
if (IS_ADMIN) {
    $cameras = $mymotionEvent->getCamerasIdsByDate($eventDate);
} else {
    $cameras = $mypermission->getCurrentUserCamerasAccess();
}

if (!empty($camerasFilter)) {
    $cameras = array_values(array_intersect($cameras, $camerasFilter));
}

// Retrieve offset from cookie if exists
if (!empty($_COOKIE['tables/motion/events/offset']) and is_numeric($_COOKIE['tables/motion/events/offset'])) {
    $reloadableTableOffset = $_COOKIE['tables/motion/events/offset'];
}

// Get list of events, with offset
$reloadableTableContent = $mymotionEvent->getByDateAndCamera($eventDate, $cameras, true, $reloadableTableOffset);

// Get list of ALL events, without offset, for the total count
$reloadableTableTotalItems = count($mymotionEvent->getByDateAndCamera($eventDate, $cameras));

// No event on this date: get the last date having events before it, for the user to go straight to it
// Same cameras as above, but the ones of an admin are not limited to those having events on this date
if ($reloadableTableTotalItems == 0) {
    $previousEventDate = $mymotionEvent->getPreviousDate($eventDate, IS_ADMIN ? ($camerasFilter ?: null) : $cameras);
}

// Get total files count for the current date and cameras filter, without the deleted files
$totalFilesCount = count(array_filter($mymotionEvent->getFilesByDateAndCamera($eventDate, $cameras), fn($file) => file_exists($file['File'])));

// Count total pages for the pagination
$reloadableTableTotalPages = ceil($reloadableTableTotalItems / 10);

// Calculate current page number
$reloadableTableCurrentPage = ceil($reloadableTableOffset / 10) + 1;

// If the user is not an admin, get user permissions
if (!IS_ADMIN) {
    $permissions = $mypermission->get($_SESSION['id']);
}

unset($mypermission);
