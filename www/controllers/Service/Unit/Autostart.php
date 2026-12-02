<?php

namespace Controllers\Service\Unit;

use Exception;

class Autostart extends \Controllers\Service\Service
{
    private $autostartController;
    private $motionServiceController;
    private $logController;
    private $arping;

    // Last time (timestamp) each known device has answered a probe, indexed by IP address
    private $lastSeen = [];

    // Interval (seconds) between two checks of the start / stop / restart request files
    private const REQUEST_CHECK_INTERVAL = 1;

    // Interval (seconds) between two autostart evaluations (time periods and device presence)
    private const AUTOSTART_INTERVAL = 5;

    // Delay (seconds) without any answer from all known devices before considering that nobody is home
    private const ABSENCE_DELAY = 30;

    // Timeout (seconds) of a device probe
    private const PROBE_TIMEOUT = 2;

    public function __construct(string $unit)
    {
        parent::__construct($unit);

        $this->autostartController = new \Controllers\Motion\Autostart();
        $this->motionServiceController = new \Controllers\Motion\Service();
        $this->logController = new \Controllers\Log\Log();

        // arping is used in addition to ping to detect devices that ignore ICMP requests (e.g. sleeping smartphones)
        $this->arping = is_executable('/usr/bin/arping');
    }

    /**
     *  Start motion service if a start request file is found
     */
    private function start(): void
    {
        if (!file_exists(DATA_DIR . '/start-motion.request')) {
            return;
        }

        parent::log('A start of motion service is required. Starting...');

        unlink(DATA_DIR . '/start-motion.request');

        try {
            $this->motionServiceController->start();
            parent::log('Motion service successfully started');
        } catch (Exception $e) {
            // Log to the web interface so the user can see the error
            $this->logController->log('error', 'Motion start request', 'Error while starting motion service: ' . $e->getMessage());
            parent::logError('Error while starting motion service: ' . $e->getMessage());
        }
    }

    /**
     *  Stop motion service if a stop request file is found
     */
    private function stop(): void
    {
        if (!file_exists(DATA_DIR . '/stop-motion.request')) {
            return;
        }

        parent::log('A stop of motion service is required. Stopping...');

        unlink(DATA_DIR . '/stop-motion.request');

        try {
            $this->motionServiceController->stop();
            parent::log('Motion service successfully stopped');
        } catch (Exception $e) {
            // Log to the web interface so the user can see the error
            $this->logController->log('error', 'Motion stop request', 'Error while stopping motion service: ' . $e->getMessage());
            parent::logError('Error while stopping motion service: ' . $e->getMessage());
        }
    }

    /**
     *  Restart motion service if a restart request file is found
     */
    private function restart(): void
    {
        if (!file_exists(DATA_DIR . '/restart-motion.request')) {
            return;
        }

        parent::log('A restart of motion service is required. Restarting...');

        unlink(DATA_DIR . '/restart-motion.request');

        /**
         *  Stop motion service
         */
        try {
            $this->motionServiceController->stop();
            parent::log('Motion service successfully stopped');
        } catch (Exception $e) {
            // Log to the web interface so the user can see the error
            $this->logController->log('error', 'Motion restart request', 'Error while stopping motion service: ' . $e->getMessage());
            parent::logError('Error while stopping motion service: ' . $e->getMessage());
            return;
        }

        /**
         *  Start motion service
         */
        try {
            $this->motionServiceController->start();
        } catch (Exception $e) {
            // Log to the web interface so the user can see the error
            $this->logController->log('error', 'Motion restart request', 'Error while starting motion service: ' . $e->getMessage());
            parent::logError('Error while starting motion service: ' . $e->getMessage());
            return;
        }

        parent::log('Motion service successfully restarted');
    }

    /**
     *  Start motion service (if not already running) according to autostart configuration
     */
    private function startMotion(string $reason): void
    {
        if ($this->motionServiceController->isRunning()) {
            return;
        }

        parent::log('Starting motion according to autostart ' . $reason . ' configuration');

        try {
            $this->motionServiceController->start();
            parent::log('Motion service successfully started');
        } catch (Exception $e) {
            // Log to the web interface so the user can see the error
            $this->logController->log('error', 'Motion autostart', 'Cannot start motion service: ' . $e->getMessage());
            parent::logError('Cannot start motion service: ' . $e->getMessage());
        }
    }

    /**
     *  Stop motion service (if running) according to autostart configuration
     */
    private function stopMotion(string $reason): void
    {
        if (!$this->motionServiceController->isRunning()) {
            return;
        }

        parent::log('Stopping motion according to autostart ' . $reason . ' configuration');

        try {
            $this->motionServiceController->stop();
            parent::log('Motion service successfully stopped');
        } catch (Exception $e) {
            // Log to the web interface so the user can see the error
            $this->logController->log('error', 'Motion autostart', 'Cannot stop motion service: ' . $e->getMessage());
            parent::logError('Cannot stop motion service: ' . $e->getMessage());
        }
    }

    /**
     *  Return the time period [start, end] (timestamps) defined for a day, or null if no time period is defined for this day
     *  $date is the date (Y-m-d) of the day the time period starts
     */
    private function getTimePeriod(array $configuration, string $day, string $date): array|null
    {
        $start = $configuration[$day . '_start'];
        $end   = $configuration[$day . '_end'];

        // --:-- means no time period for this day
        if (empty($start) or empty($end)) {
            return null;
        }

        $startTime = strtotime($date . ' ' . $start);

        // 00:00 - 00:00 means the whole day
        if ($start == '00:00' and $end == '00:00') {
            return [$startTime, strtotime($date . ' +1 day')];
        }

        // An end time before the start time means that the time period ends the next day (e.g. 18:00 - 06:00 or 18:00 - 00:00)
        if ($end < $start) {
            return [$startTime, strtotime($date . ' ' . $end . ' +1 day')];
        }

        return [$startTime, strtotime($date . ' ' . $end)];
    }

    /**
     *  Return true if current time is in a time period, false if it is not.
     *  Return null if there is no time period to take into account today (no time period today and no time period from yesterday
     *  ending today), in which case motion service is left as it is.
     */
    private function isInTimePeriod(array $configuration): bool|null
    {
        $time        = time();
        $previousDay = date('l', strtotime('yesterday', $time));
        $inPeriod    = null;

        /**
         *  Yesterday's time period, only taken into account if it ends today (e.g. 18:00 - 06:00)
         */
        $period = $this->getTimePeriod($configuration, $previousDay, date('Y-m-d', strtotime('yesterday', $time)));

        if ($period !== null and $configuration[$previousDay . '_end'] < $configuration[$previousDay . '_start']) {
            $inPeriod = ($time >= $period[0] and $time < $period[1]);
        }

        /**
         *  Today's time period
         */
        $period = $this->getTimePeriod($configuration, date('l', $time), date('Y-m-d', $time));

        if ($period !== null) {
            $inPeriod = ($inPeriod === true or ($time >= $period[0] and $time < $period[1]));
        }

        return $inPeriod;
    }

    /**
     *  Run a probe command on each IP address in parallel. Return the IP addresses that have answered.
     */
    private function runProbes(string $command, array $ips): array
    {
        $processes = [];
        $answered  = [];

        foreach ($ips as $ip) {
            $process = new \Controllers\Process($command . ' ' . escapeshellarg($ip) . ' > /dev/null 2>&1');
            $process->setBackground(true);
            $process->execute();

            $processes[$ip] = $process;
        }

        // Wait for all probes to complete
        while (!empty($processes)) {
            usleep(100000);

            foreach ($processes as $ip => $process) {
                if ($process->isRunning()) {
                    continue;
                }

                if ($process->getExitCode() == 0) {
                    $answered[] = $ip;
                }

                $process->close();
                unset($processes[$ip]);
            }
        }

        return $answered;
    }

    /**
     *  Probe devices and return the IP addresses that have answered.
     *  Devices are first probed with an ARP request: most smartphones answer it from their Wi-Fi chip without waking up
     *  (ARP offload), which saves their battery, and sleeping smartphones often ignore ICMP requests anyway.
     *  Devices that did not answer are then probed with an ICMP ping (e.g. devices outside of the local subnet).
     */
    private function probe(array $ips): array
    {
        $answered = [];

        if ($this->arping) {
            // -f: stop at the first reply, -c 2 -w 2: send up to 2 requests in 2 seconds
            $answered = $this->runProbes('/usr/bin/arping -q -f -c 2 -w ' . self::PROBE_TIMEOUT, $ips);
        }

        $remaining = array_diff($ips, $answered);

        if (!empty($remaining)) {
            $answered = array_merge($answered, $this->runProbes('/usr/bin/ping -q -n -c 1 -W ' . self::PROBE_TIMEOUT, $remaining));
        }

        return $answered;
    }

    /**
     *  Start or stop motion service depending on known devices presence on the local network
     *  - motion is stopped as soon as at least one device answers
     *  - motion is started when no device has answered for ABSENCE_DELAY seconds
     */
    private function devicePresence(): void
    {
        $devices = $this->autostartController->getDevices();

        if (empty($devices)) {
            parent::logDebug('No known device configured');
            return;
        }

        $names = array_column($devices, 'Name', 'Ip');
        $ips   = array_keys($names);

        /**
         *  Forget removed devices. Newly added devices (and all devices when the service starts) are considered as
         *  just seen, so that motion is not started before they had ABSENCE_DELAY seconds to answer.
         */
        $this->lastSeen = array_intersect_key($this->lastSeen, $names);

        foreach ($ips as $ip) {
            if (!isset($this->lastSeen[$ip])) {
                $this->lastSeen[$ip] = time();
            }
        }

        $answered = $this->probe($ips);

        /**
         *  At least one device has answered: someone is home
         */
        if (!empty($answered)) {
            foreach ($answered as $ip) {
                $this->lastSeen[$ip] = time();
                parent::logDebug('Device ' . $names[$ip] . ' (' . $ip . ') has answered');
            }

            parent::logDebug('At least 1 active device has been found on the network - someone is home');
            $this->stopMotion('device presence');
            return;
        }

        /**
         *  No device has answered, but one of them has answered recently: wait before considering that nobody is home
         */
        $elapsed = time() - max($this->lastSeen);

        if ($elapsed < self::ABSENCE_DELAY) {
            parent::logDebug('No device has answered for ' . $elapsed . ' seconds, waiting ' . (self::ABSENCE_DELAY - $elapsed) . ' more seconds before considering that nobody is home');
            return;
        }

        parent::logDebug('No active device found on the network for ' . $elapsed . ' seconds - nobody is home');
        $this->startMotion('device presence');
    }

    /**
     *  Start or stop motion service depending on autostart configuration (time periods and device presence)
     */
    private function autostart(): void
    {
        /**
         *  Always get settings to check if autostart and device presence are enabled, cause it
         *  can be disabled at any moment by the user from the web ui
         */
        $configuration = $this->autostartController->getConfiguration();

        if ($configuration['Status'] != 'enabled') {
            parent::logDebug('Time-slots and devices autostart is disabled');
            return;
        }

        $devicePresence = ($configuration['Device_presence'] == 'enabled');
        $inTimePeriod   = $this->isInTimePeriod($configuration);

        /**
         *  Time period has priority over device presence when current time is in a time period
         */
        if ($inTimePeriod === true) {
            if ($devicePresence) {
                parent::logDebug('Current autostart priority is: time-period');
            }

            $this->startMotion('time');
            return;
        }

        /**
         *  Outside of time periods, device presence takes over if enabled
         */
        if ($devicePresence) {
            parent::logDebug('Current autostart priority is: devices');
            $this->devicePresence();
            return;
        }

        if ($inTimePeriod === false) {
            $this->stopMotion('time');
        }
    }

    /**
     *  Run motion service autostart
     */
    public function run(): void
    {
        parent::log('Launching autostart');

        if (!$this->arping) {
            parent::log('arping is not available, device presence will be detected with ping only');
        }

        $lastAutostart = 0;

        while (true) {
            sleep(self::REQUEST_CHECK_INTERVAL);

            // Check if a start of motion is required
            $this->start();

            // Check if a restart of motion is required
            $this->restart();

            // Check if a stop of motion is required
            $this->stop();

            if (time() - $lastAutostart < self::AUTOSTART_INTERVAL) {
                continue;
            }

            $lastAutostart = time();

            try {
                $this->autostart();
            } catch (Exception $e) {
                // Log to the web interface so the user can see the error
                $this->logController->log('error', 'Motion autostart', 'Error while executing autostart: ' . $e->getMessage());
                parent::logError('Error while executing autostart: ' . $e->getMessage());
            }
        }
    }
}
