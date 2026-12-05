<?php

namespace Controllers\Motion;

use Exception;
use Controllers\Mail;
use Controllers\Utils\Convert;
use Controllers\Utils\Validate;
use Controllers\Filesystem\Directory;

class Event
{
    // Default number of days to keep the events medias
    public const DEFAULT_RETENTION = 30;

    private $model;
    private $layoutContainerReloadController;
    private $logController;

    public function __construct()
    {
        $this->model = new \Models\Motion\Event();
        $this->layoutContainerReloadController = new \Controllers\Layout\ContainerReload();
        $this->logController = new \Controllers\Log\Log();
    }

    /**
     *  Check that the specified motion event Id is valid
     *  Motion event Ids are only made of digits, but letters, hyphens and underscores are tolerated
     */
    private function checkEventId(string $motionEventId): void
    {
        if (empty($motionEventId) or !Validate::alphaNumericHyphen($motionEventId)) {
            throw new Exception(__('Invalid event Id'));
        }
    }

    /**
     *  Add a new event to database
     */
    public function new(string $motionEventId, int $motionEventIdShort, int $cameraId)
    {
        $dateStart = date('Y-m-d');
        $timeStart = date('H:i:s');

        $this->checkEventId($motionEventId);

        /**
         *  Check if event already exists
         */
        if ($this->exists($motionEventId) === true) {
            return;
        }

        /**
         *  Motion only processes one event at a time for each camera: if another one is still in progress, its end has been missed
         */
        $this->model->endInterrupted($cameraId);

        /**
         *  Add event to database
         */
        $this->model->new($motionEventId, $motionEventIdShort, $dateStart, $timeStart, $cameraId);

        /**
         *  Send mail alert, if enabled
         */
        if (ALERT_ENABLED == 'enabled') {
            $this->alert('event', $dateStart, $timeStart, $motionEventId);
        }

        /**
         *  Refresh page
         */
        $this->layoutContainerReloadController->reload('motion/events/list');
        $this->layoutContainerReloadController->reload('buttons/bottom');
    }

    /**
     *  End an event
     */
    public function end(string $motionEventId)
    {
        $this->checkEventId($motionEventId);

        $this->model->end($motionEventId);

        /**
         *  Refresh page
         */
        $this->layoutContainerReloadController->reload('motion/events/list');
        $this->layoutContainerReloadController->reload('buttons/bottom');
    }

    /**
     *  End all the events that are still in progress, to be used when motion is not running: they have been interrupted
     *  (e.g. the container has been stopped), motion will never signal their end
     */
    public function endInterrupted(): void
    {
        $this->model->endInterrupted();
    }

    /**
     *  Acquit all events
     *  Non-administrators can only acquit the events of the cameras they are allowed to access
     */
    public function acquitAll()
    {
        if (IS_ADMIN) {
            $this->model->acquitAll();
            return;
        }

        $permissionController = new \Controllers\User\Permission();
        $cameras = $permissionController->getCurrentUserCamerasAccess();

        if (!empty($cameras)) {
            $this->model->acquitAll($cameras);
        }
    }

    /**
     *  Mark an event as seen
     */
    public function seen(int $id)
    {
        $this->model->seen($id);
    }

    /**
     *  Return total unseen events count
     */
    public function getUnseenCount(int|null $cameraId = null)
    {
        return $this->model->getUnseenCount($cameraId);
    }

    /**
     *  Return total unseen events count of the cameras the current user is allowed to access
     */
    public function getCurrentUserUnseenCount(): int
    {
        if (IS_ADMIN) {
            return (int) $this->model->getUnseenCount();
        }

        $count = 0;
        $permissionController = new \Controllers\User\Permission();

        foreach ($permissionController->getCurrentUserCamerasAccess() as $cameraId) {
            $count += (int) $this->model->getUnseenCount($cameraId);
        }

        return $count;
    }

    /**
     *  Attach a file to an event
     */
    public function attachFile(string $motionEventId, string $file, int $width, int $height, int $fps, int $changed_pixels)
    {
        /**
         *  Generate date and time of the event file
         */
        $date = date('Y-m-d');
        $time = date('H:i');

        $this->checkEventId($motionEventId);

        /**
         *  Check that provided file is valid (must exist and be in captures directory)
         *  Then only use the resolved path, so that the checked path and the used path are the same
         */
        $realpath = realpath($file);

        if ($realpath === false or !str_starts_with($realpath, CAPTURES_DIR . '/') or !is_file($realpath)) {
            throw new Exception(__('The specified file is invalid.'));
        }

        $file = $realpath;

        /**
         *  File must be a picture or a movie
         */
        if (!preg_match('/\.(jpg|jpeg|mp4|mov|mkv|webm)$/', $file)) {
            throw new Exception(__('The specified file extension is not allowed.'));
        }

        /**
         *  Check that MIME type is valid
         */
        if (!in_array(mime_content_type($file), ['image/jpeg', 'video/mp4', 'video/quicktime', 'video/x-matroska', 'video/webm'])) {
            throw new Exception(__('The specified file MIME type is not allowed.'));
        }

        /**
         *  Read the resolution, framerate and duration from the file itself. The values provided by motion are the ones of the detection stream,
         *  while the recorded stream may be another one (high resolution stream): only use them if the file cannot be read
         */
        $properties = $this->getFileProperties($file);

        /**
         *  Attach file to event
         */
        $this->model->attachFile(
            $motionEventId,
            $file,
            Convert::sizeToHuman(filesize($file), true),
            $properties['width'] ?? $width,
            $properties['height'] ?? $height,
            $properties['fps'] ?? $fps,
            $properties['duration'] ?? null,
            $changed_pixels
        );

        /**
         *  If the file is a movie and its duration has been found, then create a thumbnail image for it (if not already exist), at the middle of the movie
         */
        if (isset($properties['duration']) and !file_exists($file . '.thumbnail.avif')) {
            $myprocess = new \Controllers\Process('/usr/bin/ffmpeg -loglevel error -ss ' . gmdate("H:i:s", (int) ($properties['duration'] / 2)) . ' -i ' . escapeshellarg($file) . ' -vf "scale=320:320:force_original_aspect_ratio=decrease" -frames:v 1 -c:v libsvtav1 -preset 8 -threads 1 -crf 32 ' . escapeshellarg($file . '.thumbnail.avif'));
            $myprocess->execute();
            $myprocess->close();
        }

        /**
         *  Send alert with the file attached, if enabled
         */
        if (ALERT_ENABLED == 'enabled') {
            $this->alert('file', $date, $time, $motionEventId, $file);
        }

        /**
         *  Refresh page
         */
        $this->layoutContainerReloadController->reload('motion/events/list');
    }

    /**
     *  Return the properties of a media file, read from the file itself: width, height, fps and duration (in seconds)
     *  The properties that cannot be found are not returned (e.g. a picture has no framerate and no duration)
     */
    public function getFileProperties(string $file): array
    {
        $properties = [];

        /**
         *  Case it's a picture
         */
        if (preg_match('/\.(jpg|jpeg|png)$/', $file)) {
            $size = getimagesize($file);

            if ($size !== false) {
                $properties['width'] = $size[0];
                $properties['height'] = $size[1];
            }

            return $properties;
        }

        /**
         *  Case it's a movie
         */
        $myprocess = new \Controllers\Process('/usr/bin/ffprobe -loglevel quiet -select_streams v:0 -show_entries stream=width,height,avg_frame_rate:format=duration -of default=noprint_wrappers=1 ' . escapeshellarg($file));
        $myprocess->execute();
        $output = $myprocess->getOutput();
        $myprocess->close();

        // One property per line, e.g. width=1920, avg_frame_rate=25/1, duration=14.792000
        foreach (explode("\n", $output) as $line) {
            [$name, $value] = array_pad(explode('=', trim($line), 2), 2, '');

            if (in_array($name, ['width', 'height']) and (int) $value > 0) {
                $properties[$name] = (int) $value;
            }

            if ($name == 'avg_frame_rate') {
                [$frames, $seconds] = array_pad(explode('/', $value), 2, 1);

                // 0/0 if the framerate is unknown
                if ((int) $frames > 0 and (int) $seconds > 0) {
                    $properties['fps'] = (int) round($frames / $seconds);
                }
            }

            // Rounded down, as the video players do
            if ($name == 'duration' and is_numeric($value)) {
                $properties['duration'] = max(1, (int) $value);
            }
        }

        return $properties;
    }

    /**
     *  Return the start time of a media file, as a timestamp
     *  It is part of the default file names (see Motion\Template), otherwise use the date of the file, which is the end of the recording for a movie
     */
    public function getFileTime(string $file, int $duration = 0): int
    {
        if (preg_match('/(\d{4}-\d{2}-\d{2})_(\d{2})h(\d{2})m(\d{2})s/', basename($file), $matches)) {
            $time = strtotime($matches[1] . ' ' . $matches[2] . ':' . $matches[3] . ':' . $matches[4]);

            if ($time !== false) {
                return $time;
            }
        }

        return filemtime($file) - $duration;
    }

    /**
     *  Send a mail alert on a new motion event
     */
    private function alert(string $type, string $date, string $time, string $motionEventId, string $file = '')
    {
        $mymotionAlert = new \Controllers\Motion\Alert();
        $mycamera = new \Controllers\Camera\Camera();

        /**
         *  Get alert settings
         */
        $alertConfiguration = $mymotionAlert->getConfiguration();

        /**
         *  Get today alert configuration
         */
        $day = date('l');
        $alertTodayStart = $alertConfiguration[$day . '_start'];
        $alertTodayEnd = $alertConfiguration[$day . '_end'];
        $alertRecipient = $alertConfiguration['Recipient'];

        /**
         *  Quit if one alert parameter is empty
         */
        if (empty($alertTodayStart) || empty($alertTodayEnd)) {
            return;
        }

        /**
         *  If end time has been set at 00:00, then alert should always be send until the end of the day.
         *  So convert it to a high number to pass all conditions and be sure to send alert till the end of the day.
         */
        if ($alertTodayEnd == '00:00') {
            $alertTodayEnd = '23:59:59';
        }

        /**
         *  Get camera name from the specified event
         */
        $cameraName = $mycamera->getNameByEventId($motionEventId);
        $motionEventIdShort = $this->getEventIdShort($motionEventId);

        /**
         *  If actual time is between alert time slot, then send alert
         */
        $actualTime = time();

        if ($actualTime > strtotime($alertTodayStart) && $actualTime < strtotime($alertTodayEnd)) {
            /**
             *  Building final subject and message
             */
            if ($type == 'event') {
                $mailSubject = 'Motion-UI - ' . $cameraName . ' - event #' . $motionEventIdShort . ' - New motion detected';
                $mailMessage = '<p><b>Camera</b>: ' . $cameraName . '<br>';
                $mailMessage .= '<b>Event</b>: #' . $motionEventIdShort . ' (#' . $motionEventId . ')<br>';
                $mailMessage .= '<b>Date</b>: ' . $date . ' ' . $time . '<br><br></p>';
                $mailMessage .= '<p>A new motion has been detected by this camera.<br></p>';
                new Mail($alertRecipient, $mailSubject, $mailMessage, __SERVER_PROTOCOL__ . '://' . WWW_HOSTNAME . '/live', 'Live stream');
            }

            if ($type == 'file') {
                $mailSubject = 'Motion-UI - ' . $cameraName . ' - event #' . $motionEventIdShort . ' - Attached file';
                $mailMessage = '<p><b>Camera</b>: ' . $cameraName . '<br>';
                $mailMessage .= '<b>Event</b>: #' . $motionEventIdShort . ' (#' . $motionEventId . ')<br>';
                $mailMessage .= '<b>Date</b>: ' . $date . ' ' . $time . '<br><br></p>';

                /**
                 *  Calculate attached file size
                 */
                $fileSize = filesize($file);

                /**
                 *  If file size is lower than 10MB, then attach it to the mail
                 */
                if ($fileSize < 10000000) {
                    $mailMessage .= '<p>A new attached file has been generated from this event.<br></p>';
                    new Mail($alertRecipient, $mailSubject, $mailMessage, __SERVER_PROTOCOL__ . '://' . WWW_HOSTNAME . '/live', 'Live stream', $file);
                } else {
                    $mailMessage .= '<p>Cannot attach file to the mail because it is too big (>10MB).<br></p>';
                    new Mail($alertRecipient, $mailSubject, $mailMessage, __SERVER_PROTOCOL__ . '://' . WWW_HOSTNAME . '/live', 'Live stream');
                }
            }
        }
    }

    /**
     *  Get events details for the specified date, with offset
     *  It is possible to add an offset to the request
     */
    public function getByDate(string $date, bool $withOffset = false, int $offset = 0)
    {
        return $this->model->getByDate($date, $withOffset, $offset);
    }

    /**
     *  Get events details for the specified date and camera(s)
      * It is possible to add an offset to the request
     */
    public function getByDateAndCamera(string $date, array $cameras, bool $withOffset = false, int $offset = 0): array
    {
        return $this->model->getByDateAndCamera($date, $cameras, $withOffset, $offset);
    }

    /**
     *  Get the Ids of the cameras having events on the specified date, including the cameras that have been deleted since
     */
    public function getCamerasIdsByDate(string $date): array
    {
        return $this->model->getCamerasIdsByDate($date);
    }

    /**
     *  Get the last date having events before the specified date, for the specified cameras or for all cameras (null)
     */
    public function getPreviousDate(string $date, array|null $cameras = null): string
    {
        return $this->model->getPreviousDate($date, $cameras);
    }

    /**
     *  Get files recorded for the specified date and camera(s)
     */
    public function getFilesByDateAndCamera(string $date, array $cameras): array
    {
        $files = [];

        foreach ($cameras as $cameraId) {
            if (!is_numeric($cameraId)) {
                throw new Exception(sprintf(__('Invalid camera Id: %s'), $cameraId));
            }

            $files = array_merge($files, $this->model->getFilesByDateAndCamera($date, $cameraId));
        }

        return $files;
    }

    /**
     *  Return events between dates
     */
    public function getBetweenDate(string $dateStart, string $dateEnd)
    {
        return $this->model->getBetweenDate($dateStart, $dateEnd);
    }

    /**
     *  Get total recorded files count for the specified date
     */
    public function getTotalFileByDate(string $date)
    {
        return count($this->model->getFilesByDate($date));
    }

    /**
     *  Return events start date and time, with their recorded files count, between dates (included)
     */
    public function getBetweenDateWithFilesCount(string $dateStart, string $dateEnd): array
    {
        return $this->model->getBetweenDateWithFilesCount($dateStart, $dateEnd);
    }

    /**
     *  Get files recorded for the specified motion event Id
     */
    public function getFilesByMotionEventId(string $motionEventId)
    {
        return $this->model->getFilesByMotionEventId($motionEventId);
    }

    /**
     *  Return event short Id from full Id
     */
    public function getEventIdShort(string $motionEventId)
    {
        return $this->model->getEventIdShort($motionEventId);
    }

    /**
     *  Get event image or video path to visualize
     */
    public function getFilePath(string $fileId)
    {
        /**
         *  File Id must be numeric
         */
        if (!is_numeric($fileId)) {
            throw new Exception(__('The specified file is invalid.'));
        }

        return $this->model->getFilePath($fileId);
    }

    /**
     *  Get total media size for the specified date
     */
    public function getTotalMediaSizeByDate(string $date, array $cameras): string
    {
        $totalSize = 0;

        // Date is used to build paths
        Validate::date($date);

        /**
         *  Non-administrators can only get the size of the cameras they are allowed to access
         */
        if (!IS_ADMIN) {
            $permissionController = new \Controllers\User\Permission();
            $camerasAccess = $permissionController->getCurrentUserCamerasAccess();

            if (empty($cameras)) {
                $cameras = $camerasAccess;
            } else {
                $cameras = array_intersect(array_map('intval', $cameras), $camerasAccess);
            }

            // No camera accessible
            if (empty($cameras)) {
                return Convert::sizeToHuman(0);
            }
        }

        if (!file_exists(CAPTURES_DIR)) {
            throw new Exception(__('No captures directory found'));
        }

        if (!empty($cameras)) {
            foreach ($cameras as $cameraId) {
                if (!is_numeric($cameraId)) {
                    throw new Exception(sprintf(__('Invalid camera Id: %s'), $cameraId));
                }

                if (is_dir(CAPTURES_DIR . '/camera-' . $cameraId . '/' . $date)) {
                    $totalSize += Directory::getSize(CAPTURES_DIR . '/camera-' . $cameraId . '/' . $date);
                }
            }
        } else {
            // Loop through each camera directory to get the total size of the capture directory for the specified date
            foreach (glob(CAPTURES_DIR . '/*', GLOB_ONLYDIR) as $cameraDir) {
                if (is_dir($cameraDir . '/' . $date)) {
                    $totalSize += Directory::getSize($cameraDir . '/' . $date);
                }
            }
        }

        // Format and return the size
        return Convert::sizeToHuman($totalSize);
    }

    /**
     *  Check if event exists
     */
    public function exists(string $motionEventId)
    {
        return $this->model->exists($motionEventId);
    }

    /**
     *  Delete event media file(s)
     */
    public function deleteFile(array $filesId)
    {
        // TODO: add a permission for usage users to delete or not files
        if (!IS_ADMIN) {
            throw new Exception(__('You are not allowed to delete files'));
        }

        if (empty($filesId)) {
            throw new Exception(__('No file has been specified'));
        }

        foreach ($filesId as $fileId) {
            /**
             *  Get file path
             */
            $filePath = $this->model->getFilePath($fileId);

            if (empty($filePath)) {
                throw new Exception(__('The specified file is invalid.'));
            }

            /**
             *  Delete file, unless it has already been deleted in the meantime (e.g. by another user): the next ones still have to be
             */
            if (file_exists($filePath)) {
                if (!is_writeable($filePath)) {
                    throw new Exception(sprintf(__('File %s is not writeable'), '<b>' . $filePath . '</b>'));
                }

                if (!unlink($filePath)) {
                    throw new Exception(sprintf(__('Could not delete file %s'), '<b>' . $filePath . '</b>'));
                }
            }

            /**
             *  Delete its thumbnail, if any (movies only)
             */
            foreach (['.thumbnail.avif', '.thumbnail.jpg'] as $extension) {
                if (file_exists($filePath . $extension) and !unlink($filePath . $extension)) {
                    throw new Exception(sprintf(__('Could not delete file %s'), '<b>' . $filePath . $extension . '</b>'));
                }
            }
        }
    }
}
