<?php

namespace Controllers\Camera;

use Controllers\Utils\Validate;
use Exception;

class Timelapse
{
    // Default number of seconds between two captures, and default number of days to keep the images
    public const DEFAULT_INTERVAL = 300;
    public const DEFAULT_RETENTION = 30;

    private $cameraController;

    public function __construct()
    {
        $this->cameraController = new \Controllers\Camera\Camera();
    }

    /**
     *  Return the intervals between two captures that can be selected: number of seconds => label
     */
    public static function getIntervals(): array
    {
        return [
            5    => __('5 seconds'),
            10   => __('10 seconds'),
            15   => __('15 seconds'),
            30   => __('30 seconds'),
            60   => __('1 minute'),
            300  => __('5 minutes'),
            600  => __('10 minutes'),
            900  => __('15 minutes'),
            1800 => __('30 minutes'),
            3600 => __('1 hour')
        ];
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

        if (empty($date)) {
            $date = date('Y-m-d');
        }

        $cameraName = $this->cameraController->getNameById($cameraId);
        $pictures = $this->getPictures($cameraId, $date);

        // Index of the picture to print first, the first one by default
        $index = (int) array_search($picture, $pictures);

        ob_start();
        include(ROOT . '/views/includes/camera/timelapse.inc.php');
        $form = ob_get_clean();

        return $form;
    }

    /**
     *  Return the names of the timelapse pictures of a camera for the specified date, from the oldest to the newest
     */
    private function getPictures(int $cameraId, string $date): array
    {
        /**
         *  Glob pattern to match .avif and .jpg files (older pictures are in jpg, newer ones are in avif)
         *  Remove jpg in one year
         */
        $pictures = glob(CAMERAS_TIMELAPSE_DIR . '/camera-' . $cameraId . '/' . $date . '/timelapse_*.{avif,jpg}', GLOB_BRACE);
        $pictures = array_map('basename', $pictures ?: []);

        // Glob returns all the .avif files, then all the .jpg files
        sort($pictures);

        return $pictures;
    }
}
