<?php

namespace Controllers\Camera;

use DOMDocument;
use Exception;

/**
 *  Remote image cameras: webcams that have no video stream but publish a picture from time to time (Skaping webcams)
 *  They use neither go2rtc nor motion: their latest picture is downloaded by the background service (see
 *  Controllers\Service\Unit\RemoteImage) and displayed as is in the cameras grid (see js/classes/Camera/ImageConnect.js)
 */
class RemoteImage
{
    /**
     *  Camera params that are not relevant without video stream (their fields are hidden in the forms), with their neutral value
     */
    public const PARAMS = [
        'main-stream-rotate' => '0',
        'secondary-stream-device' => '',
        'username' => '',
        'password' => '',
        'onvif-enable' => 'false',
        'motion-detection-enable' => 'false',
        'stream-technology' => 'image'
    ];

    private $httpRequestController;

    public function __construct()
    {
        $this->httpRequestController = new \Controllers\HttpRequest();
    }

    /**
     *  Return true if the URL is a Skaping page, normally the one of a webcam (e.g. https://www.skaping.com/grenoble/bastille)
     *  The forms use the same condition to hide the irrelevant fields (see isRemoteImage() in js/events/camera/edit.js)
     */
    public static function isRemoteImage(string $url): bool
    {
        return preg_match('#^https?://(www\.)?skaping\.com(/|$)#i', $url) === 1;
    }

    /**
     *  Return the path to the latest downloaded picture of the camera
     *  The modification time of this file is the date the picture was taken
     */
    public static function getFile(int $id): string
    {
        return CAMERAS_REMOTE_IMAGES_DIR . '/camera-' . $id . '/latest.jpg';
    }

    /**
     *  Find the latest picture published by the webcam, from the URL of its page
     *  Return the URL of the picture and the date it was taken (timestamp)
     */
    public function find(string $url): array
    {
        $pictureUrl = '';
        $date = false;

        $page = $this->httpRequestController->get(['url' => $url, 'connectTimeout' => 5, 'timeout' => 10]);

        /**
         *  The latest picture is the preview image of the page: <meta property="og:image" content="...">
         */
        $document = new DOMDocument();
        $document->loadHTML($page, LIBXML_NOERROR | LIBXML_NOWARNING);

        foreach ($document->getElementsByTagName('meta') as $meta) {
            if ($meta->getAttribute('property') === 'og:image') {
                $pictureUrl = $meta->getAttribute('content');
                break;
            }
        }

        /**
         *  The picture URL contains the date it was taken, e.g. https://.../2026/12/22/large/22-00.jpg
         *  This is always the time in Paris, even if the webcam is located in another timezone
         */
        if (preg_match('#^https://.+/([0-9]{4})/([0-9]{2})/([0-9]{2})/(?:large/)?([0-9]{2})-([0-9]{2})\.jpg$#', $pictureUrl, $matches)) {
            $date = strtotime($matches[1] . '-' . $matches[2] . '-' . $matches[3] . ' ' . $matches[4] . ':' . $matches[5] . ' Europe/Paris');
        }

        /**
         *  Any other picture does not come from a webcam (e.g. Skaping redirects unknown URLs to its home page)
         */
        if ($date === false) {
            throw new Exception(__('No webcam picture found at this URL'));
        }

        return ['url' => $pictureUrl, 'date' => $date];
    }

    /**
     *  Download the latest picture published by the webcam, from the URL of its page
     */
    public function get(string $url): array
    {
        return $this->download($this->find($url));
    }

    /**
     *  Save the picture of the camera
     */
    public function save(int $id, array $picture): void
    {
        $file = self::getFile($id);
        $tempFile = $file . '.' . uniqid();

        if (!is_dir(dirname($file)) and !mkdir(dirname($file), 0770, true)) {
            throw new Exception(sprintf(__('Could not create directory: %s'), dirname($file)));
        }

        // Rename a temporary file, so that an incomplete picture is never displayed
        if (file_put_contents($tempFile, $picture['content']) === false or !touch($tempFile, $picture['date']) or !rename($tempFile, $file)) {
            throw new Exception(sprintf(__('Could not save webcam picture: %s'), $file));
        }
    }

    /**
     *  Update the picture of the camera, only if the webcam has published a new one
     *  Return true if the picture has been updated
     */
    public function refresh(int $id, string $url): bool
    {
        $file = self::getFile($id);
        $picture = $this->find($url);

        if (is_file($file) and filemtime($file) === $picture['date']) {
            return false;
        }

        $this->save($id, $this->download($picture));

        return true;
    }

    /**
     *  Delete the picture of the camera
     */
    public function delete(int $id): void
    {
        $directory = dirname(self::getFile($id));

        if (!\Controllers\Filesystem\Directory::deleteRecursive($directory)) {
            throw new Exception(sprintf(__('Could not delete camera data directory: %s'), $directory));
        }
    }

    /**
     *  Download a picture returned by find()
     */
    private function download(array $picture): array
    {
        $content = $this->httpRequestController->get(['url' => $picture['url'], 'connectTimeout' => 5, 'timeout' => 15]);

        // Make sure that the content is a picture
        $size = getimagesizefromstring($content);

        if ($size === false or $size[2] !== IMAGETYPE_JPEG) {
            throw new Exception(__('The webcam picture is invalid'));
        }

        return ['date' => $picture['date'], 'content' => $content, 'width' => $size[0], 'height' => $size[1]];
    }
}
