<?php

namespace Controllers\Camera;

class Config
{
    /**
     *  Return camera configuration template
     */
    public function getTemplate()
    {
        return [
            'name' => '',
            'main-stream' => [
                'device' => '',
                'resolution' => '640x360',
                'width' => '640',
                'height' => '360',
                'framerate' => 25,
                'rotate' => '0',
                'text-left' => '',
                'text-right' => '',
                'timestamp-left' => '',
                'timestamp-right' => '',
            ],
            'secondary-stream' => [
                'device' => '',
                'resolution' => '640x360',
                'width' => '640',
                'height' => '360',
                'framerate' => 25,
            ],
            'authentication' => [
                'username' => '',
                'password' => '',
            ],
            'stream' => [
                'enable' => 'true',
                'technology' => 'mse'
            ],
            'grid' => [
                'columns' => 1
            ],
            'motion-detection' => [
                'enable' => 'true',
                // Events medias retention in days
                'retention' => \Controllers\Motion\Event::DEFAULT_RETENTION
            ],
            'timelapse' => [
                'enable' => 'false',
                // Interval in seconds, retention in days
                'interval' => Timelapse::DEFAULT_INTERVAL,
                'retention' => Timelapse::DEFAULT_RETENTION,
                // 'all-day' or 'time-slot'
                'period' => 'all-day',
                'start' => '08:00',
                'end' => '18:00'
            ],
            'monitoring' => [
                'enable' => 'false',
                'recipients' => []
            ],
            'hardware-acceleration' => 'false',
            'onvif' => [
                'enable' => 'false',
                'port' => '80',
                'uri' => '',
                'url' => '',
            ],
        ];
    }
}
