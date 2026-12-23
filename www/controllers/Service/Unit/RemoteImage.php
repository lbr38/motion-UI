<?php

namespace Controllers\Service\Unit;

use JsonException;
use Exception;

class RemoteImage extends \Controllers\Service\Service
{
    private $cameraController;
    private $remoteImageController;

    public function __construct(string $unit)
    {
        parent::__construct($unit);

        $this->cameraController = new \Controllers\Camera\Camera();
        $this->remoteImageController = new \Controllers\Camera\RemoteImage();
    }

    /**
     *  Download the latest picture of the remote image cameras, if a new one has been published
     */
    public function run(): void
    {
        foreach ($this->cameraController->get() as $camera) {
            try {
                try {
                    $configuration = json_decode($camera['Configuration'], true, 512, JSON_THROW_ON_ERROR);
                } catch (JsonException $e) {
                    throw new Exception('failed to decode JSON camera configuration: ' . $e->getMessage());
                }

                /**
                 *  Skip cameras that are not remote images
                 */
                if ($configuration['stream']['technology'] != 'image') {
                    continue;
                }

                /**
                 *  Skip camera if its picture is not used (neither displayed nor captured for the timelapse)
                 */
                if ($configuration['stream']['enable'] != 'true' and $configuration['timelapse']['enable'] != 'true') {
                    continue;
                }

                if ($this->remoteImageController->refresh($camera['Id'], $configuration['main-stream']['device'])) {
                    parent::log('New picture downloaded for camera #' . $camera['Id'] . ' (' . $configuration['name'] . ')');
                }
            } catch (Exception $e) {
                // Log error but continue with next camera
                parent::logError('Error while downloading the latest picture of camera #' . $camera['Id'] . ': ' . $e->getMessage());
            }
        }
    }
}
