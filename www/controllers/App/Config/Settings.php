<?php

namespace Controllers\App\Config;

class Settings
{
    public static function get()
    {
        $__LOAD_SETTINGS_ERROR = 0;
        $__LOAD_SETTINGS_MESSAGES = [];

        $mysettings = new \Controllers\Settings();
        $mymotionAlert = new \Controllers\Motion\Alert();

        /**
         *  Get all settings
         */
        $settings = $mysettings->get();

        if (!defined('WWW_HOSTNAME')) {
            if (file_exists(ROOT . '/.fqdn')) {
                define('WWW_HOSTNAME', trim(file_get_contents(ROOT . '/.fqdn')));
            } else {
                define('WWW_HOSTNAME', 'localhost');
            }
        }

        if (!defined('HOME_PAGE')) {
            if (file_exists(DATA_DIR . '/.homepage')) {
                define('HOME_PAGE', trim(file_get_contents(DATA_DIR . '/.homepage')));
            } else {
                define('HOME_PAGE', '');
            }
        }

        if (!defined('STREAM_DEFAULT_TECHNOLOGY')) {
            if (!empty($settings['Stream_default_technology'])) {
                define('STREAM_DEFAULT_TECHNOLOGY', $settings['Stream_default_technology']);
            } else {
                define('STREAM_DEFAULT_TECHNOLOGY', 'mse');
            }
        }

        /**
         *  Alerts settings
         */
        if (!defined('ALERT_ENABLED')) {
            define('ALERT_ENABLED', $mymotionAlert->getStatus());
        }

        if (!defined('__LOAD_SETTINGS_ERROR')) {
            define('__LOAD_SETTINGS_ERROR', $__LOAD_SETTINGS_ERROR);
        }
        if (!defined('__LOAD_SETTINGS_MESSAGES')) {
            define('__LOAD_SETTINGS_MESSAGES', $__LOAD_SETTINGS_MESSAGES);
        }
    }
}
