<?php

namespace Controllers\Motion;

use Controllers\Utils\Validate;
use Exception;

class Device
{
    private $model;

    public function __construct()
    {
        $this->model = new \Models\Motion\Device();
    }

    /**
     *  Add a new device name and ip address to known devices
     */
    public function add(string $name, string $ip)
    {
        if (!IS_ADMIN) {
            throw new Exception(__('You are not allowed to execute this action.'));
        }

        $name = Validate::string($name);
        $ip = trim($ip);

        /**
         *  The IP address is used in a ping command by the autostart service, it must be a valid IP address
         */
        if (filter_var($ip, FILTER_VALIDATE_IP) === false) {
            throw new Exception(__('Invalid IP address'));
        }

        $this->model->add($name, $ip);
    }

    /**
     *  Remove a known device
     */
    public function remove(int $id)
    {
        if (!IS_ADMIN) {
            throw new Exception(__('You are not allowed to execute this action.'));
        }

        if (!is_numeric($id)) {
            throw new Exception(__('Invalid device id'));
        }

        $this->model->remove($id);
    }
}
