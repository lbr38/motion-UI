<?php

/**
 *  Get CPU usage
 */
if ($_POST['action'] == 'get-cpu-usage') {
    // System monitoring is only available to administrators
    if (!IS_ADMIN) {
        response(HTTP_BAD_REQUEST, __('You are not allowed to execute this action.'));
    }

    try {
        $content = \Controllers\System\Monitoring\Cpu::getUsage();
    } catch (Exception $e) {
        response(HTTP_BAD_REQUEST, $e->getMessage());
    }

    response(HTTP_OK, $content);
}

response(HTTP_BAD_REQUEST, __('Invalid action'));
