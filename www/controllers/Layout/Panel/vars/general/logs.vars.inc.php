<?php
include_once(ROOT . '/config/service-units.php');

/**
 *  Get the status of each service unit
 *  Most of them are only executed periodically by the main service: when they are not running, print their schedule instead
 */
$mainServiceRunning = \Controllers\Service\Service::isRunning();

foreach ($units as $name => $properties) {
    $units[$name]['running'] = \Controllers\Service\Service::isRunning($name);
    $units[$name]['schedule'] = null;

    if ($mainServiceRunning) {
        $units[$name]['schedule'] = match ($properties['frequency']) {
            'every-minute' => __('Every minute'),
            'every-hour'   => __('Every hour'),
            'every-day'    => sprintf(__('Every day at %s'), $properties['time']),
            default        => null
        };
    }
}

unset($mainServiceRunning);
