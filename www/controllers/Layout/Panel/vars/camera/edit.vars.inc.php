<?php
if (!IS_ADMIN) {
    throw new Exception(__('You are not allowed to access this panel.'));
}

$mycamera = new \Controllers\Camera\Camera();
$cameraConfigController = new \Controllers\Camera\Config();
$userController = new \Controllers\User\User();
$cameraId = $item['id'];
$onvifFieldsClass = '';
$monitoringFieldsClass = '';
$timelapseFieldsClass = '';
$timelapseTimeSlotClass = '';
$videoStreamParamsClass = '';

/**
 *  Get camera configuration
 */
$camera = $mycamera->getConfiguration($cameraId);

/**
 *  Get all users emails
 */
$usersEmails = $userController->getEmails();

/**
 *  Get cameras raw params
 */
try {
    $cameraRawParams = json_decode($camera['Configuration'], true, 512, JSON_THROW_ON_ERROR);
} catch (JsonException $e) {
    throw new Exception(sprintf(__('Error: could not retrieve camera #%s configuration: %s'), $cameraId, $e->getMessage()));
}

/**
 *  If camera is a remote image, hide the params that are only relevant for a video stream
 */
if ($cameraRawParams['stream']['technology'] == 'image') {
    $videoStreamParamsClass = 'hide';
}

/**
 *  If ONVIF is not enabled, hide ONVIF fields
 */
if (empty($cameraRawParams['onvif']['enable']) or $cameraRawParams['onvif']['enable'] != "true") {
    $onvifFieldsClass = 'hide';
}

/**
 *  Motion detection and timelapse params, with their default value if they are not set yet
 */
$motionDetection = array_merge($cameraConfigController->getTemplate()['motion-detection'], $cameraRawParams['motion-detection']);
$timelapse = array_merge($cameraConfigController->getTemplate()['timelapse'], $cameraRawParams['timelapse']);
$timelapseIntervals = \Controllers\Camera\Timelapse::getIntervals();

/**
 *  If timelapse is not enabled, hide timelapse fields
 */
if ($timelapse['enable'] != 'true') {
    $timelapseFieldsClass = 'hide';
}

/**
 *  If timelapse images are captured all day, hide the time slot
 */
if ($timelapse['period'] != 'time-slot') {
    $timelapseTimeSlotClass = 'hide';
}

/**
 *  If monitoring is not enabled, hide monitoring fields
 */
if (empty($cameraRawParams['monitoring']['enable']) or $cameraRawParams['monitoring']['enable'] != "true") {
    $monitoringFieldsClass = 'hide';
}

$monitoringRecipients = $cameraRawParams['monitoring']['recipients'] ?? [];

unset($mycamera, $cameraConfigController, $userController);
