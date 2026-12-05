<?php

namespace Controllers\Camera;

use Exception;
use JsonException;

class Stream
{
    private $model;
    private $cameraController;

    public function __construct()
    {
        $this->model = new \Models\Camera\Stream();
        $this->cameraController = new \Controllers\Camera\Camera();
    }

    /**
     *  Enable or disable the camera stream
     */
    public function enable(int $id, string $enable): void
    {
        if (!IS_ADMIN) {
            throw new Exception(__('You are not allowed to execute this action.'));
        }

        if (!in_array($enable, ['true', 'false'])) {
            throw new Exception(__('Invalid stream status'));
        }

        $this->saveParam($id, 'stream', 'enable', $enable);
    }

    /**
     *  Set the number of columns the camera takes up in the grid
     */
    public function resize(int $id, string $columns): void
    {
        if (!IS_ADMIN) {
            throw new Exception(__('You are not allowed to execute this action.'));
        }

        if (!$this->cameraController->existId($id)) {
            throw new Exception(__('Camera does not exist'));
        }

        // The grid has 4 columns at most
        if (!in_array($columns, ['1', '2', '3', '4'], true)) {
            throw new Exception(__('Invalid parameter'));
        }

        $this->saveParam($id, 'grid', 'columns', (int) $columns);
    }

    /**
     *  Save a single parameter of the camera configuration
     */
    private function saveParam(int $id, string $section, string $name, string|int $value): void
    {
        /**
         *  Get camera configuration
         */
        $configuration = $this->cameraController->getConfiguration($id);

        /**
         *  Decode the configuration
         */
        try {
            $configuration = json_decode($configuration['Configuration'], true, 512, JSON_THROW_ON_ERROR);
        } catch (JsonException $e) {
            throw new Exception('Could not decode camera configuration from JSON');
        }

        /**
         *  Set the parameter
         */
        $configuration[$section][$name] = $value;

        /**
         *  Encode the configuration
         */
        try {
            $configuration = json_encode($configuration, JSON_THROW_ON_ERROR);
        } catch (JsonException $e) {
            throw new Exception('Could not encode camera configuration to JSON');
        }

        /**
         *  Save the configuration
         */
        $this->cameraController->saveGlobalConfiguration($id, $configuration);
    }

    /**
     *  Get the camera grid order
     */
    public function getOrder(): array
    {
        $order = $this->model->getOrder();

        if (empty($order)) {
            return [];
        }

        try {
            return json_decode($order, true, 512, JSON_THROW_ON_ERROR);
        } catch (JsonException|Exception $e) {
            throw new Exception('Could not decode camera order from JSON');
        }
    }

    /**
     *  Return stream informations (resolution, framerate)
     */
    public function getInfo(string $url)
    {
        if (!IS_ADMIN) {
            throw new Exception(__('You are not allowed to execute this action.'));
        }

        $data = [];

        $process = new \Controllers\Process('/usr/bin/ffprobe -timeout 5000000 -loglevel quiet -select_streams v:0 -show_entries stream=width,height,avg_frame_rate -of default=noprint_wrappers=1 ' . escapeshellarg($url));
        $process->execute();
        $output = trim($process->getOutput());
        $process->close();

        if ($process->getExitCode() != 0) {
            throw new Exception(sprintf(__('Could not get stream info from URL: %s'), $output));
        }

        if (empty($output)) {
            throw new Exception(__('No stream info found at the URL'));
        }

        $lines = explode("\n", $output);

        foreach ($lines as $line) {
            [$key, $value] = explode('=', $line);
            $data[$key] = $value;
        }

        return $data;
    }

    /**
     *  Sort the camera grid
     */
    public function sort(array $order): void
    {
        if (!IS_ADMIN) {
            throw new Exception(__('You are not allowed to sort the cameras'));
        }

        /**
         *  Clean empty values from the order
         */
        $order = array_filter($order);

        /**
         *  Check that the order is an array of integers
         */
        foreach ($order as $key => $value) {
            if (!is_numeric($value)) {
                throw new Exception(sprintf(__('Invalid order value: %s'), $value));
            }
        }

        /**
         *  Encode the order to JSON
         */
        try {
            $order = json_encode($order, JSON_THROW_ON_ERROR);
        } catch (JsonException $e) {
            throw new Exception('Could not encode camera sort order to JSON');
        }

        /**
         *  Save the order in the database
         */
        $this->model->sort($order);
    }

    /**
     *  Add camera Id to the grid order
     */
    public function addToOrder(int $id): void
    {
        /**
         *  Get current cameras order
         */
        $order = $this->getOrder();

        /**
         *  If the camera Id already exists in the order, nothing to add
         */
        if (in_array($id, $order)) {
            return;
        }

        /**
         *  Add new camera Id to the order
         */
        $order[] = $id;

        /**
         *  Save the new order
         */
        try {
            $this->sort(array_map('strval', $order)); // Convert all values to strings
        } catch (Exception $e) {
            throw new Exception(sprintf(__('Could not save camera order: %s'), $e->getMessage()));
        }
    }

    /**
     *  Remove camera Id from the grid order
     */
    public function removeFromOrder(int $id): void
    {
        /**
         *  Get current cameras order
         */
        $order = $this->getOrder();

        /**
         *  If there is no current order, nothing to remove
         */
        if (empty($order)) {
            return;
        }

        /**
         *  If the camera Id does not exist in the order, nothing to remove
         */
        if (($key = array_search($id, $order)) === false) {
            return;
        }

        /**
         *  Remove camera Id from order array if it exists
         */
        unset($order[$key]);

        /**
         *  Save the new order
         */
        try {
            $this->sort($order);
        } catch (Exception $e) {
            throw new Exception(sprintf(__('Could not save camera order: %s'), $e->getMessage()));
        }

        unset($order);
    }

    /**
     *  Check if the stream is active
     *  Returns true if the stream is active, error message otherwise
     */
    public function isActive(string $url): bool|string
    {
        // A remote image is active if its latest picture is available
        if (RemoteImage::isRemoteImage($url)) {
            try {
                $remoteImageController = new \Controllers\Camera\RemoteImage();
                $remoteImageController->find($url);
            } catch (Exception $e) {
                return $e->getMessage();
            }

            return true;
        }

        $process = new \Controllers\Process('/usr/bin/ffprobe -timeout 5000000 -loglevel error -select_streams v:0 -show_entries stream=width,height -of default=noprint_wrappers=1 ' . escapeshellarg($url));
        $process->execute();
        $output = trim($process->getOutput());
        $process->close();

        if ($process->getExitCode() != 0) {
            return $output;
        }

        return true;
    }

    /**
     *  Get latest camera stream status from the database
     */
    public function getLatestStatus(int $id): array
    {
        return $this->model->getLatestStatus($id);
    }

    /**
     *  Set camera stream status in the database
     */
    public function setStatus(int $id, int $mainStreamStatus, int $secStreamStatus, string $mainStreamDetails = '', string $secStreamDetails = ''): void
    {
        $this->model->setStatus($id, $mainStreamStatus, $secStreamStatus, $mainStreamDetails, $secStreamDetails);
    }
}
