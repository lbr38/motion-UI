<?php

namespace Controllers\Service\Unit;

use JsonException;
use Exception;
use Error;

class Timelapse extends \Controllers\Service\Service
{
    // Number of seconds between two checks of the cameras to capture (the shortest interval that can be selected)
    private const CHECK_INTERVAL = 5;

    // Maximum number of pictures encoded at the same time: each one uses about 230 MB of memory in 1080p and 610 MB in 4K
    private const MAX_ENCODINGS = 2;

    // Number of times a capture is tried, and number of seconds between two attempts
    private const MAX_ATTEMPTS = 2;
    private const RETRY_DELAY = 2;

    private $cameraController;

    // Captures in progress, by camera Id (only one per camera)
    // Each capture has two steps: 'download' the picture, then 'encode' it
    private $captures = [];

    // Hash of the latest downloaded picture of each camera, by camera Id
    private $hashes = [];

    public function __construct(string $unit)
    {
        parent::__construct($unit);

        $this->cameraController = new \Controllers\Camera\Camera();
    }

    /**
     *  Run timelapse
     *  The captures run in background, so that a slow or unreachable camera does not delay the other ones
     */
    public function run(): void
    {
        parent::log('Starting timelapse');

        $lastCheck = time();

        while (true) {
            $now = time();

            if (intdiv($now, self::CHECK_INTERVAL) != intdiv($lastCheck, self::CHECK_INTERVAL)) {
                try {
                    $this->schedule($lastCheck, $now);
                } catch (Exception | Error $e) {
                    parent::logError('Error while retrieving the cameras to capture: ' . $e->getMessage());
                }

                $lastCheck = $now;
            }

            $this->runCaptures();

            // Sleep until the next check, or just a moment if there are captures to follow
            if (empty($this->captures)) {
                sleep(self::CHECK_INTERVAL - (time() % self::CHECK_INTERVAL));
            } else {
                usleep(100000);
            }
        }
    }

    /**
     *  Add the captures to do since the last check
     */
    private function schedule(int $lastCheck, int $now): void
    {
        // Always retrieve the cameras, in case their settings have been changed by the user
        foreach ($this->cameraController->get() as $camera) {
            try {
                try {
                    $configuration = json_decode($camera['Configuration'], true, 512, JSON_THROW_ON_ERROR);
                } catch (JsonException $e) {
                    throw new Exception('failed to decode JSON camera configuration: ' . $e->getMessage());
                }

                /**
                 *  Skip camera if timelapse is not enabled
                 */
                if ($configuration['timelapse']['enable'] != 'true') {
                    continue;
                }

                /**
                 *  Timelapse capture should match a correct time interval (e.g 01:00:00 or 01:00:05 or 01:05, etc.) depending on the timelapse interval (seconds)
                 *  Skip camera if there is no such time since the last check
                 */
                $interval = max(1, (int) ($configuration['timelapse']['interval'] ?? '') ?: \Controllers\Camera\Timelapse::DEFAULT_INTERVAL);
                $time = intdiv($now, $interval) * $interval;

                if ($time <= $lastCheck) {
                    continue;
                }

                /**
                 *  Capture the current frame of the stream
                 */
                $source = 'http://127.0.0.1:1984/api/frame.jpeg?src=camera_' . $camera['Id'];

                /**
                 *  A remote image has no stream: capture its latest picture, at the time it was taken
                 */
                if ($configuration['stream']['technology'] == 'image') {
                    $file = \Controllers\Camera\RemoteImage::getFile($camera['Id']);
                    $source = 'file://' . $file;

                    // The picture may have been replaced since the last check
                    clearstatcache();

                    if (!file_exists($file)) {
                        throw new Exception('no picture available yet');
                    }

                    $time = filemtime($file);
                }

                /**
                 *  Skip camera if the picture is not in its capture period
                 */
                if (!$this->isInPeriod($configuration['timelapse'], $time)) {
                    continue;
                }

                /**
                 *  Skip camera if its latest picture has already been captured (remote image)
                 */
                $target = CAMERAS_TIMELAPSE_DIR . '/camera-' . $camera['Id'] . '/' . date('Y-m-d', $time) . '/timelapse_' . date('H-i-s', $time) . '.avif';

                if (file_exists($target)) {
                    continue;
                }

                /**
                 *  Skip camera if its previous capture is not finished yet
                 */
                if (isset($this->captures[$camera['Id']])) {
                    parent::log('Skipping timelapse capture for camera #' . $camera['Id'] . ' (' . $configuration['name'] . '): the previous one is still in progress');
                    continue;
                }

                $this->captures[$camera['Id']] = [
                    'name'       => $configuration['name'],
                    'source'     => $source,
                    'target'     => $target,
                    'step'       => 'download',
                    'process'    => null,
                    'attempts'   => 0,
                    'start-time' => $now
                ];
            } catch (Exception $e) {
                // Log error but continue with next camera
                parent::logError('Error while executing timelapse capture for camera #' . $camera['Id'] . ': ' . $e->getMessage());
            }
        }
    }

    /**
     *  Return true if the specified time is in the capture period of the camera
     */
    private function isInPeriod(array $timelapse, int $time): bool
    {
        // Capture all day by default
        if (($timelapse['period'] ?? 'all-day') != 'time-slot') {
            return true;
        }

        $start = $timelapse['start'] . ':00';
        $end = $timelapse['end'] . ':00';
        $time = date('H:i:s', $time);

        // The period ends the next day, e.g. from 22:00 to 06:00
        if ($end < $start) {
            return ($time >= $start or $time <= $end);
        }

        return ($time >= $start and $time <= $end);
    }

    /**
     *  Move the captures forward: process the steps that are finished, then start the ones that are waiting
     */
    private function runCaptures(): void
    {
        $encodings = 0;

        foreach ($this->captures as $id => $capture) {
            if ($capture['process'] === null) {
                continue;
            }

            if ($capture['process']->isRunning()) {
                $encodings += $capture['step'] == 'encode' ? 1 : 0;
                continue;
            }

            try {
                $this->finishStep($id);
            } catch (Exception $e) {
                $this->fail($id, $e->getMessage());
            }
        }

        foreach ($this->captures as $id => $capture) {
            if ($capture['process'] !== null or $capture['start-time'] > time()) {
                continue;
            }

            if ($capture['step'] == 'encode' and ++$encodings > self::MAX_ENCODINGS) {
                continue;
            }

            $this->startStep($id);
        }
    }

    /**
     *  Start the current step of a capture, in background
     *  Temporary files are used, so that an incomplete picture is never displayed
     */
    private function startStep(int $id): void
    {
        $picture = escapeshellarg($this->getTempFile($id, 'jpg'));
        $image = escapeshellarg($this->getTempFile($id, 'avif'));

        if ($this->captures[$id]['step'] == 'download') {
            $this->captures[$id]['attempts']++;

            // Never use the picture of a previous capture, if it has been interrupted
            $this->removeTempFiles($id);

            // A camera may only send a complete frame every 10 seconds or more, so do not give up too early
            $command = '/usr/bin/curl --silent --show-error --fail --max-time 30 --output ' . $picture . ' ' . escapeshellarg($this->captures[$id]['source']);
        } else {
            $command = '/usr/bin/timeout 60 /usr/bin/ffmpeg -nostdin -y -loglevel error -i ' . $picture;
            // Crop odd dimensions (common for panoramas), which are not supported by the encoder
            $command .= ' -vf "crop=trunc(iw/2)*2:trunc(ih/2)*2"';
            // Use a single thread (lp=1): same image, but the encoder uses 3 to 4 times less memory
            $command .= ' -c:v libsvtav1 -crf 30 -preset 10 -svtav1-params lp=1 ' . $image;
        }

        // SVT_LOG: only print the errors of the encoder
        $this->captures[$id]['process'] = new \Controllers\Process($command, ['SVT_LOG' => '1']);
        $this->captures[$id]['process']->setBackground(true);
        $this->captures[$id]['process']->execute();
    }

    /**
     *  Process the result of the current step of a capture
     */
    private function finishStep(int $id): void
    {
        $capture = $this->captures[$id];
        $file = $this->getTempFile($id, $capture['step'] == 'download' ? 'jpg' : 'avif');

        $output = trim(preg_replace('/\s+/', ' ', $capture['process']->getOutput()));
        $exitCode = $capture['process']->getExitCode();
        $capture['process']->close();
        $this->captures[$id]['process'] = null;

        if ($exitCode !== 0) {
            throw new Exception('failed to ' . $capture['step'] . ' the picture (exit code ' . $exitCode . ')' . ($output != '' ? ': ' . $output : ''));
        }

        // PHP keeps the size and existence of files in cache
        clearstatcache();

        // go2rtc returns an empty picture if the camera is unreachable
        if (!is_file($file) or filesize($file) === 0) {
            throw new Exception('no picture received, the camera may be unreachable');
        }

        if ($capture['step'] == 'download') {
            $hash = md5_file($file);

            /**
             *  Ignore the picture if it is identical to the previous one
             */
            if ($hash === ($this->hashes[$id] ?? '')) {
                parent::logDebug('Ignoring timelapse image of camera #' . $id . ' (' . $capture['name'] . '): identical to the previous one');
                $this->remove($id);
                return;
            }

            $this->captures[$id]['hash'] = $hash;
            $this->captures[$id]['step'] = 'encode';
            return;
        }

        $this->save($id);
    }

    /**
     *  Save the encoded image
     */
    private function save(int $id): void
    {
        $capture = $this->captures[$id];
        $targetDir = dirname($capture['target']);

        // The camera may have been deleted during the capture
        if (!$this->cameraController->existId($id)) {
            $this->remove($id);
            return;
        }

        /**
         *  Create timelapse directory if it does not exist, with the date of the capture
         */
        if (!is_dir($targetDir) and !mkdir($targetDir, 0750, true)) {
            throw new Exception('failed to create timelapse directory: ' . $targetDir);
        }

        if (!rename($this->getTempFile($id, 'avif'), $capture['target'])) {
            throw new Exception('failed to save timelapse image: ' . $capture['target']);
        }

        $this->hashes[$id] = $capture['hash'];
        $this->remove($id);

        parent::log('Timelapse image captured for camera #' . $id . ' (' . $capture['name'] . ')');
    }

    /**
     *  Try a failed capture again from the beginning, or give up after the last attempt
     */
    private function fail(int $id, string $error): void
    {
        if ($this->captures[$id]['attempts'] < self::MAX_ATTEMPTS) {
            $this->captures[$id]['step'] = 'download';
            $this->captures[$id]['start-time'] = time() + self::RETRY_DELAY;
            return;
        }

        parent::logError('Error while executing timelapse capture for camera #' . $id . ' (' . $this->captures[$id]['name'] . '): ' . $error);

        $this->remove($id);
    }

    /**
     *  Remove a capture and its temporary files
     */
    private function remove(int $id): void
    {
        unset($this->captures[$id]);

        $this->removeTempFiles($id);
    }

    /**
     *  Remove the temporary files of the camera
     */
    private function removeTempFiles(int $id): void
    {
        clearstatcache();

        foreach (['jpg', 'avif'] as $extension) {
            if (is_file($this->getTempFile($id, $extension))) {
                unlink($this->getTempFile($id, $extension));
            }
        }
    }

    /**
     *  Return the path to a temporary file of the camera, in the same filesystem as the timelapse images
     */
    private function getTempFile(int $id, string $extension): string
    {
        return CAMERAS_TIMELAPSE_DIR . '/.camera-' . $id . '.' . $extension;
    }
}
