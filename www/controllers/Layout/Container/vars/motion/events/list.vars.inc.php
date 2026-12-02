<?php
$motionEventController = new \Controllers\Motion\Event();

// Get total unseen events
$unseenEventsTotal = $motionEventController->getCurrentUserUnseenCount();

unset($motionEventController);
