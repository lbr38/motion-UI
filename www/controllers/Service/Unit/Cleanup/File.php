<?php

namespace Controllers\Service\Unit\Cleanup;

use Exception;
use JsonException;
use \Controllers\Camera\Timelapse;
use \Controllers\Filesystem\Directory;
use \Controllers\Motion\Event;

class File extends \Controllers\Service\Service
{
    public function __construct(string $unit)
    {
        parent::__construct($unit);
    }

    /**
     *  Clean temporary files
     */
    public function run(): void
    {
        /**
         *  Clean service units logs older than 15 days
         */
        if (is_dir(SERVICE_LOGS_DIR)) {
            parent::log('Cleaning service logs...');

            $files = \Controllers\Filesystem\File::findRecursive(SERVICE_LOGS_DIR, ['log']);

            if (!empty($files)) {
                foreach ($files as $file) {
                    if (filemtime($file) < strtotime('-15 days')) {
                        if (!unlink($file)) {
                            throw new Exception('Could not delete log file ' . $file);
                        }

                        parent::log($file . ' deleted');
                    }
                }
            }
        }

        /**
         *  Clean autostart logs older than 7 days
         */
        if (is_dir(AUTOSTART_LOGS_DIR)) {
            parent::log('Cleaning autostart logs...');

            $files = glob(AUTOSTART_LOGS_DIR . '/*.log');

            if (!empty($files)) {
                foreach ($files as $file) {
                    if (filemtime($file) < strtotime('-7 days')) {
                        if (!unlink($file)) {
                            throw new Exception('Could not delete log file ' . $file);
                        }

                        parent::log($file . ' deleted');
                    }
                }
            }
        }

        /**
         *  Clean go2rtc logs older than 7 days
         */
        if (is_dir(LOGS_DIR . '/go2rtc')) {
            parent::log('Cleaning go2rtc logs...');

            $files = glob(LOGS_DIR . '/go2rtc/*.log');

            if (!empty($files)) {
                foreach ($files as $file) {
                    if (filemtime($file) < strtotime('-7 days')) {
                        if (!unlink($file)) {
                            throw new Exception('Could not delete log file ' . $file);
                        }

                        parent::log($file . ' deleted');
                    }
                }
            }
        }

        /**
         *  Clean motion logs older than 7 days
         */
        if (is_dir(LOGS_DIR . '/motion')) {
            parent::log('Cleaning motion logs...');

            $files = glob(LOGS_DIR . '/motion/*.log');

            if (!empty($files)) {
                foreach ($files as $file) {
                    if (filemtime($file) < strtotime('-7 days')) {
                        if (!unlink($file)) {
                            throw new Exception('Could not delete log file ' . $file);
                        }

                        parent::log($file . ' deleted');
                    }
                }
            }
        }

        /**
         *  Clean timelapse images older than the retention of their camera
         */
        if (is_dir(CAMERAS_TIMELAPSE_DIR)) {
            parent::log('Cleaning timelapse images...');

            $retentions = $this->getRetentions('timelapse', Timelapse::DEFAULT_RETENTION);

            // Get all timelapse directories
            $dirs = glob(CAMERAS_TIMELAPSE_DIR . '/*/*', GLOB_ONLYDIR);

            if (!empty($dirs)) {
                foreach ($dirs as $dir) {
                    $directoryDate = basename($dir);

                    // Skip directory if it is not a date
                    if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $directoryDate)) {
                        continue;
                    }

                    // Images of a deleted camera, if any: use the default retention
                    $retention = $retentions[basename(dirname($dir))] ?? Timelapse::DEFAULT_RETENTION;

                    // Skip directory if it is not older than the retention
                    if ($retention === false or $directoryDate >= date('Y-m-d', strtotime('-' . $retention . ' days'))) {
                        continue;
                    }

                    // Delete directory
                    if (!Directory::deleteRecursive($dir)) {
                        throw new Exception('Failed to delete directory ' . $dir);
                    }

                    parent::log('Directory ' . $dir . ' deleted');
                }
            }
        }

        /**
         *  Clean motion event files older than the retention of their camera
         */
        if (is_dir(CAPTURES_DIR)) {
            parent::log('Cleaning motion event files...');

            $retentions = $this->getRetentions('motion-detection', Event::DEFAULT_RETENTION);

            // The files of a deleted camera are kept on the disk: use the longest retention of the other cameras
            $longestRetention = max(array_filter($retentions) ?: [Event::DEFAULT_RETENTION]);

            // Get all event files
            $files = glob(CAPTURES_DIR . '/*/*/*/*');

            // Get all movies directories
            $moviesDirs  = glob(CAPTURES_DIR . '/*/*/movies', GLOB_ONLYDIR);

            // Get all pictures directories
            $picturesDirs = glob(CAPTURES_DIR . '/*/*/pictures', GLOB_ONLYDIR);

            // Merge movies and pictures directories
            $mediasDirs = array_merge($moviesDirs, $picturesDirs);

            // Get all day directories
            $dirs = glob(CAPTURES_DIR . '/*/*', GLOB_ONLYDIR);

            // Delete event files older than retention period
            if (!empty($files)) {
                foreach ($files as $file) {
                    // Camera directory name is the first one of the path (e.g. camera-1/2026-01-01/movies/video.mkv)
                    $retention = $retentions[explode('/', substr($file, strlen(CAPTURES_DIR . '/')))[0]] ?? $longestRetention;

                    if ($retention !== false and filemtime($file) < strtotime('-' . $retention . ' days')) {
                        if (!unlink($file)) {
                            throw new Exception('Could not delete file ' . $file);
                        }

                        parent::log($file . ' deleted');
                    }
                }
            }

            // Remove empty directories (movies and pictures directories)
            if (!empty($mediasDirs)) {
                foreach ($mediasDirs as $dir) {
                    if (Directory::isEmpty($dir)) {
                        if (!rmdir($dir)) {
                            throw new Exception('Could not delete empty directory ' . $dir);
                        }

                        parent::log('Directory ' . $dir . ' deleted');
                    }
                }
            }

            // Remove empty directories (day directories)
            if (!empty($dirs)) {
                foreach ($dirs as $dir) {
                    if (Directory::isEmpty($dir)) {
                        if (!rmdir($dir)) {
                            throw new Exception('Could not delete empty directory ' . $dir);
                        }

                        parent::log('Directory ' . $dir . ' deleted');
                    }
                }
            }
        }

        parent::log('Files cleaning finished');

        unset($dirs, $dir, $files, $file);
    }

    /**
     *  Return the number of days to keep the files of each camera, by directory name (e.g. camera-1)
     *  $type is the section of the camera configuration: 'timelapse' or 'motion-detection'
     *  The value is false if the retention cannot be read
     */
    private function getRetentions(string $type, int $default): array
    {
        $retentions = [];
        $cameraController = new \Controllers\Camera\Camera();

        foreach ($cameraController->get() as $camera) {
            try {
                $configuration = json_decode($camera['Configuration'], true, 512, JSON_THROW_ON_ERROR);
            } catch (JsonException $e) {
                // Keep the files rather than using a wrong retention
                parent::logError('Could not decode camera #' . $camera['Id'] . ' configuration from JSON, its ' . $type . ' files are not cleaned');
                $retentions['camera-' . $camera['Id']] = false;
                continue;
            }

            // Use the default retention if the camera has none
            $retentions['camera-' . $camera['Id']] = (int) ($configuration[$type]['retention'] ?? '') ?: $default;
        }

        return $retentions;
    }
}
