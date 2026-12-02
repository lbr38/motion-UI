<?php

$mymotionEvent = new \Controllers\Motion\Event();

/**
 *  Get total unseen events
 */
$unseenEventsTotal = $mymotionEvent->getCurrentUserUnseenCount();

if ($unseenEventsTotal > 99) {
    $unseenEventsTotal = '99+';
}
