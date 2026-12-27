<?php

namespace Controllers\Camera;

use Exception;

class Delete extends Camera
{
    /**
     *  Delete camera
     */
    public function delete(string $id): void
    {
        if (!IS_ADMIN) {
            throw new Exception(__('You are not allowed to delete a camera'));
        }

        $cameraStreamController = new \Controllers\Camera\Stream();
        $remoteImageController = new \Controllers\Camera\RemoteImage();

        /**
         *  Check if camera Id exist
         */
        if (!$this->existId($id)) {
            throw new Exception(__('Camera does not exist'));
        }

        /**
         *  Delete camera in database
         */
        $this->model->delete($id);

        /**
         *  Delete camera config file
         */
        if (file_exists(CAMERAS_MOTION_CONF_ENABLED_DIR . '/camera-' . $id . '.conf')) {
            if (!unlink(CAMERAS_MOTION_CONF_ENABLED_DIR . '/camera-' . $id . '.conf')) {
                throw new Exception(sprintf(__('Could not delete camera config file: %s'), CAMERAS_MOTION_CONF_ENABLED_DIR . '/camera-' . $id . '.conf'));
            }

            // Trigger motion restart if camera config file was enabled
            $this->motionServiceController->restart();
        }
        if (file_exists(CAMERAS_MOTION_CONF_AVAILABLE_DIR . '/camera-' . $id . '.conf')) {
            if (!unlink(CAMERAS_MOTION_CONF_AVAILABLE_DIR . '/camera-' . $id . '.conf')) {
                throw new Exception(sprintf(__('Could not delete camera config file: %s'), CAMERAS_MOTION_CONF_AVAILABLE_DIR . '/camera-' . $id . '.conf'));
            }
        }

        /**
         *  Delete camera data directory (timelapse images)
         */
        if (is_dir(CAMERAS_TIMELAPSE_DIR . '/camera-' . $id)) {
            if (!\Controllers\Filesystem\Directory::deleteRecursive(CAMERAS_TIMELAPSE_DIR . '/camera-' . $id)) {
                throw new Exception(sprintf(__('Could not delete camera data directory: %s'), CAMERAS_TIMELAPSE_DIR . '/camera-' . $id));
            }
        }

        /**
         *  Delete camera picture (remote image)
         */
        $remoteImageController->delete($id);

        /**
         *  Delete camera Onvif cache
         */
        \Controllers\Onvif\Onvif::deleteCache(\Controllers\Onvif\PtzMove::getCacheFile($id));

        /**
         *  Remove stream from go2rtc
         *  Do not restart go2rtc to avoid unnecessary restarts
         */
        $this->go2rtcController->removeStream($id, false);

        /**
         *  Remove camera Id from grid order
         */
        $cameraStreamController->removeFromOrder($id);

        unset($cameraStreamController, $remoteImageController);
    }
}
