<?php

namespace Controllers\Motion;

use Exception;
use JsonException;
use Controllers\Utils\Validate;

class Config
{
    private $motionServiceController;

    public function __construct()
    {
        $this->motionServiceController = new \Controllers\Motion\Service();
    }

    /**
     *  Return motion configuration params from a file
     */
    public function getConfig(string $file): array
    {
        $currentParams = [];

        /**
         *  Get current params in the file
         */
        if (!is_readable($file)) {
            throw new Exception(sprintf(__('Could not read configuration file: %s'), $file));
        }

        $content = file_get_contents($file);

        if ($content === false) {
            throw new Exception(sprintf(__('Could not retrieve configuration file content: %s'), $file));
        }

        /**
         *  Split lines
         */
        $lines = explode("\n", $content);

        foreach ($lines as $line) {
            $status = 'enabled';
            $param = '';
            $value = '';

            $line = trim($line);

            // Ignore line if it's a comment
            if (preg_match('/^#/', $line)) {
                continue;
            }

            // Ignore line if empty
            if (empty($line)) {
                continue;
            }

            /**
             *  Split line in key and value
             *  eg. key value
             *  First word is the key, the rest is the value
             */
            $line = explode(' ', $line, 2);
            $param = trim($line[0]);
            if (isset($line[1])) {
                $value = trim($line[1]);
            }

            /**
             *  If param starts with ';' then it is disabled
             */
            if (preg_match('/^;/', $param)) {
                $status = 'disabled';
                $param = preg_replace('/^;/', '', $param);
            }

            /**
             *  Add param to currentParams
             */
            $currentParams[$param] = [
                'status' => $status,
                'value' => $value
            ];
        }

        return $currentParams;
    }

    /**
     *  Edit motion configuration file
     */
    public function edit(string $file, array $params): void
    {
        /**
         *  Order params
         */
        ksort($params);

        /**
         *  Write new configuration
         */
        $this->write($file, $params);
    }

    /**
     *  Write motion configuration to file
     */
    public function write(string $file, array $params): void
    {
        $content = '';

        /**
         *  If configuration file already exist, check if it is readable and writeable
         */
        if (file_exists($file)) {
            if (!is_readable($file)) {
                throw new Exception(sprintf(__('Motion configuration file is not readable: %s'), $file));
            }
            if (!is_writeable($file)) {
                throw new Exception(sprintf(__('Motion configuration file is not writeable: %s'), $file));
            }
        }

        /**
         *  Sort params
         */
        ksort($params);

        foreach ($params as $name => $details) {
            $name    = Validate::string($name);
            $enabled = $details['enabled'];
            $value   = $details['value'];

            /**
             *  Check that parameter name is valid and does not contains invalid characters
             */
            if (!Validate::alphaNumericHyphen($name)) {
                throw new Exception(sprintf(__('%s parameter name contains invalid character(s)'), $name));
            }

            /**
             *  Check that parameter value does not contain line breaks or control characters
             *  Each line of the file is a directive: a line break would add another (arbitrary) directive
             */
            if (!is_scalar($value) or preg_match('/[\x00-\x1F\x7F]/', (string) $value)) {
                throw new Exception(sprintf(__('%s parameter value contains invalid character(s)'), $name));
            }

            if ($enabled == 'true') {
                $status = '';
            } else {
                $status = ';';
            }

            $content .= $status . htmlspecialchars_decode($name) . " " . htmlspecialchars_decode($value) . PHP_EOL . PHP_EOL;
        }

        /**
         *  Write new params to file
         */
        if (!file_put_contents($file, trim($content))) {
            throw new Exception(sprintf(__('Could not write to configuration file: %s'), $file));
        }

        unset($content);
    }

    /**
     *  Edit motion configuration file (in /var/lib/motionui/cameras/)
     */
    public function configure(string $cameraId, array $params): void
    {
        if (!IS_ADMIN) {
            throw new Exception(__('You are not allowed to execute this action.'));
        }

        $cameraController = new \Controllers\Camera\Camera();

        /**
         *  Camera Id is used to build the configuration file path, it must be an existing camera Id
         */
        if (!ctype_digit($cameraId) or !$cameraController->existId($cameraId)) {
            throw new Exception(__('Camera does not exist'));
        }

        $file = CAMERAS_MOTION_CONF_AVAILABLE_DIR . '/camera-' . $cameraId . '.conf';

        /**
         *  Write new configuration to file
         */
        $this->write($file, $params);

        /**
         *  Convert params to JSON
         */
        try {
            $paramsJson = json_encode($params, JSON_THROW_ON_ERROR);
        } catch (JsonException $e) {
            throw new Exception('Could not encode params to JSON: ' . $e->getMessage());
        }

        /**
         *  Save new configuration to database
         */
        $cameraController->saveMotionConfiguration($cameraId, $paramsJson);

        /**
         *  Restart motion service if running
         */
        $this->motionServiceController->restart();

        unset($cameraController, $params, $paramsJson);
    }

    /**
     *  Enable motion camera configuration file
     */
    public function enable(int $id): void
    {
        $filenameAvailable = CAMERAS_MOTION_CONF_AVAILABLE_DIR . '/camera-' . $id . '.conf';
        $filenameEnabled = CAMERAS_MOTION_CONF_ENABLED_DIR . '/camera-' . $id . '.conf';

        if (!file_exists($filenameAvailable)) {
            throw new Exception(__('Camera configuration file does not exist'));
        }

        /**
         *  Enable camera configuration file
         */
        if (!file_exists($filenameEnabled)) {
            if (!symlink($filenameAvailable, $filenameEnabled)) {
                throw new Exception(__('Could not enable camera configuration file'));
            }
        }

        /**
         *  Restart motion service if running
         */
        $this->motionServiceController->restart();
    }

    /**
     *  Disable motion camera configuration file
     */
    public function disable(int $id): void
    {
        $filenameAvailable = CAMERAS_MOTION_CONF_AVAILABLE_DIR . '/camera-' . $id . '.conf';
        $filenameEnabled = CAMERAS_MOTION_CONF_ENABLED_DIR . '/camera-' . $id . '.conf';

        if (!file_exists($filenameAvailable)) {
            throw new Exception(__('Camera configuration file does not exist'));
        }

        /**
         *  Ignore if camera configuration file is already disabled
         */
        if (!file_exists($filenameEnabled)) {
            return;
        }

        /**
         *  Disable camera configuration file
         */
        if (!unlink($filenameEnabled)) {
            throw new Exception(__('Could not disable camera configuration file'));
        }

        /**
         *  Restart motion service if running
         */
        $this->motionServiceController->restart();
    }
}
