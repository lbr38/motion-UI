<?php

namespace Controllers\Motion;

use Controllers\Utils\Validate;
use Exception;

class Alert
{
    private $model;

    public function __construct()
    {
        $this->model = new \Models\Motion\Alert();
    }

    /**
     *  Returns actual alerts time slots configuration
     */
    public function getConfiguration()
    {
        /**
         *  Get actual configuration
         */
        $configuration = $this->model->getConfiguration();

        return $configuration;
    }

    /**
     *  Returns alert parameter status
     */
    public function getStatus()
    {
        $status = $this->getConfiguration();

        return $status['Status'];
    }

    /**
     *  Enable / disable motion alerts
     */
    public function enable(string $status)
    {
        if (!IS_ADMIN) {
            throw new Exception(__('You are not allowed to execute this action.'));
        }

        if ($status != 'enabled' and $status != 'disabled') {
            throw new Exception(__('Invalid parameter'));
        }

        $this->model->enable($status);
    }

    /**
     *  Configure motion alerts
     */
    public function configure(string $mondayStart, string $mondayEnd, string $tuesdayStart, string $tuesdayEnd, string $wednesdayStart, string $wednesdayEnd, string $thursdayStart, string $thursdayEnd, string $fridayStart, string $fridayEnd, string $saturdayStart, string $saturdayEnd, string $sundayStart, string $sundayEnd, string $mailRecipient)
    {
        if (!IS_ADMIN) {
            throw new Exception(__('You are not allowed to execute this action.'));
        }

        // Times must be empty or in the HH:MM format
        foreach ([$mondayStart, $mondayEnd, $tuesdayStart, $tuesdayEnd, $wednesdayStart, $wednesdayEnd, $thursdayStart, $thursdayEnd, $fridayStart, $fridayEnd, $saturdayStart, $saturdayEnd, $sundayStart, $sundayEnd] as $time) {
            if (!Validate::time($time)) {
                throw new Exception(__('Invalid parameter'));
            }
        }

        // Recipient(s) must be valid email address(es), comma separated
        foreach (explode(',', $mailRecipient) as $recipient) {
            if (trim($recipient) !== '' and !Validate::email($recipient)) {
                throw new Exception(__('Invalid email address format'));
            }
        }

        $this->model->configure(
            Validate::string($mondayStart),
            Validate::string($mondayEnd),
            Validate::string($tuesdayStart),
            Validate::string($tuesdayEnd),
            Validate::string($wednesdayStart),
            Validate::string($wednesdayEnd),
            Validate::string($thursdayStart),
            Validate::string($thursdayEnd),
            Validate::string($fridayStart),
            Validate::string($fridayEnd),
            Validate::string($saturdayStart),
            Validate::string($saturdayEnd),
            Validate::string($sundayStart),
            Validate::string($sundayEnd),
            Validate::string($mailRecipient)
        );
    }
}
