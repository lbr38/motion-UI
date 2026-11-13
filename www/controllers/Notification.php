<?php

namespace Controllers;

use Exception;
use Controllers\Utils\Validate;

class Notification
{
    private $model;

    public function __construct()
    {
        $this->model = new \Models\Notification();
    }

    /**
     *  Retrieve all notifications from github
     */
    public function retrieve()
    {
        $notifications = file_get_contents(PROJECT_GIT_REPO_RAW . '/notifications/notifications.json');

        if ($notifications === false) {
            throw new Exception(__('Unable to retrieve notifications'));
        }

        $notifications = json_decode($notifications, true);

        if (!empty($notifications)) {
            foreach ($notifications as $id => $notification) {
                $title = Validate::string($notification['title']);
                $message = Validate::string($notification['message']);

                /**
                 *  Insert notficiation in database if not already exists
                 */
                if (!$this->exists($id)) {
                    $this->add($id, $title, $message);
                }
            }
        }
    }

    /**
     *  Get all notifications
     */
    public function get()
    {
        return $this->model->get();
    }

    /**
     *  Get all unread notifications
     */
    public function getUnread()
    {
        return $this->model->getUnread();
    }

    /**
     *  Add a notification
     */
    public function add(string $id, string $title, string $message)
    {
        $this->model->add($id, $title, $message);
    }

    /**
     *  Mark a notification as read
     */
    public function acquit(string $id)
    {
        if (!IS_ADMIN) {
            throw new Exception(__('You are not allowed to execute this action.'));
        }

        if (!is_numeric($id)) {
            throw new Exception(__('Invalid notification id'));
        }

        $this->model->acquit($id);
    }

    /**
     *  Check if a notification exists
     */
    public function exists(string $id)
    {
        return $this->model->exists($id);
    }
}
