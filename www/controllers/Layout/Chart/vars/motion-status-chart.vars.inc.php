<?php
$motionServiceController = new \Controllers\Motion\Service();
$labels = [];
$datasets = [];
$options = [];

/**
 *  The motion start and stop chart will print data on 24 hours
 */
$motionDailyStatus = $motionServiceController->getMotionServiceStatusStats($timeStart, $timeEnd);

foreach ($motionDailyStatus as $motionStatus) {
    $labels[] = $motionStatus['Timestamp'] * 1000;

    if ($motionStatus['Status'] == 'inactive') {
        $datasets[0]['data'][] = '0';
    }
    if ($motionStatus['Status'] == 'active') {
        $datasets[0]['data'][] = '1';
    }
}

/**
 *  Then add current motion status to the list, if the period includes the current time (1 minute tolerance for client/server clock difference)
 */
if ($timeEnd >= time() - 60) {
    $labels[] = time() * 1000;

    if ($motionServiceController->isRunning()) {
        $datasets[0]['data'][] = '1';
    } else {
        $datasets[0]['data'][] = '0';
    }
}

/**
 *  Prepare chart data
 */
$options['title']['text'] = __('Motion detection activity');
$options['dataZoom']['wheel']['ctrlKey'] = true;
$options['yaxis']['min'] = 0;
$options['yaxis']['max'] = 1;
$options['yaxis']['tickAmount'] = 1;
$options['yaxis']['labels']['formatterName'] = 'activeState';
$options['step'] = 'end';
// The status is saved every hour: beyond 1 hour and a half, the service was stopped
$options['max-gap'] = 5400;
$datasets[0]['color'] = '#F32F63';
$datasets[0]['name'] = __('Motion detection activity');

unset($motionServiceController, $motionDailyStatus, $motionStatus);
