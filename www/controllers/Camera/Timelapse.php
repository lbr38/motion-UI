<?php

namespace Controllers\Camera;

use Controllers\Utils\Validate;
use Exception;

class Timelapse
{
    private $cameraController;

    public function __construct()
    {
        $this->cameraController = new \Controllers\Camera\Camera();
    }

    /**
     *  Return timelapse container
     */
    public function display(int $cameraId, string|null $date = null, string|null $picture = null): string
    {
        $permissionController = new \Controllers\User\Permission();

        /**
         *  Check that the current user is allowed to access the camera
         */
        if (!$permissionController->hasCameraAccess($cameraId)) {
            throw new Exception(__('You are not allowed to access this camera'));
        }

        /**
         *  Date and picture are used to build paths and are printed in the page: only allow the expected formats
         *  (e.g. 2026-11-29 and timelapse_12-00-00.avif)
         */
        if (!empty($date)) {
            Validate::date($date);
        }

        if (!empty($picture) and !preg_match('/^timelapse_[0-9]{2}-[0-9]{2}-[0-9]{2}\.(avif|jpg)$/', $picture)) {
            throw new Exception(__('Invalid timelapse picture'));
        }

        ob_start();
        include(ROOT . '/views/includes/camera/timelapse.inc.php');
        $form = ob_get_clean();

        return $form;
    }
}
