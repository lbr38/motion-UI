<?php
/**
 *  6.13.0 update
 */
$motionEventController = new \Controllers\Motion\Event();

/**
 *  Add 'Duration' column to motion_events_files table
 */
if (!$this->db->columnExist('motion_events_files', 'Duration')) {
    $this->db->exec("ALTER TABLE motion_events_files ADD COLUMN Duration INTEGER");
}

/**
 *  Fix the resolution and framerate of the files recorded from another stream than the detection one
 *  There can be thousands of files: for each camera, only read the most recent one and apply its properties to the other files of the same type and resolution
 */
$groups = [];

$result = $this->db->query("SELECT motion_events_files.Id, File, Width, Height, Camera_id
FROM motion_events_files
INNER JOIN motion_events
ON motion_events.Motion_id_event = motion_events_files.Motion_id_event
ORDER BY motion_events_files.Id DESC");

while ($row = $result->fetchArray(SQLITE3_ASSOC)) {
    $group = $row['Camera_id'] . '/' . pathinfo($row['File'], PATHINFO_EXTENSION) . '/' . $row['Width'] . 'x' . $row['Height'];

    if (!isset($groups[$group])) {
        $groups[$group] = ['width' => $row['Width'], 'height' => $row['Height'], 'id' => []];
    }

    $groups[$group]['id'][] = $row['Id'];

    if (!isset($groups[$group]['properties']) and is_readable($row['File'])) {
        $properties = $motionEventController->getFileProperties($row['File']);

        // Try with the next file if this one is corrupted
        if (isset($properties['width'], $properties['height'])) {
            $groups[$group]['properties'] = $properties;
        }
    }
}

foreach ($groups as $group) {
    // No file to read, or the resolution is already the right one
    if (!isset($group['properties']) or ($group['properties']['width'] == $group['width'] and $group['properties']['height'] == $group['height'])) {
        continue;
    }

    foreach (array_chunk($group['id'], 500) as $id) {
        $stmt = $this->db->prepare("UPDATE motion_events_files SET Width = :width, Height = :height, Fps = COALESCE(:fps, Fps) WHERE Id IN (" . implode(',', $id) . ")");
        $stmt->bindValue(':width', $group['properties']['width']);
        $stmt->bindValue(':height', $group['properties']['height']);
        $stmt->bindValue(':fps', $group['properties']['fps'] ?? null);
        $stmt->execute();
    }
}

/**
 *  Timelapse interval, timelapse retention and events medias retention are now only set per camera:
 *  copy the global settings to the cameras that have no specific value, then remove them
 */
$globalSettings = [
    'Timelapse_interval'      => ['timelapse', 'interval'],
    'Timelapse_retention'     => ['timelapse', 'retention'],
    'Motion_events_retention' => ['motion-detection', 'retention']
];

// Default values, used if the global value is not accepted by the camera edit form
$template = (new \Controllers\Camera\Config())->getTemplate();

foreach ($globalSettings as $column => [$section, $param]) {
    if (!$this->db->columnExist('settings', $column)) {
        continue;
    }

    $value = (int) $this->db->querySingle("SELECT " . $column . " FROM settings");

    if ($param == 'retention') {
        $value = min($value, 99999);
    }

    if ($value < 1 or ($param == 'interval' and !array_key_exists($value, \Controllers\Camera\Timelapse::getIntervals()))) {
        $value = $template[$section][$param];
    }

    $configurations = [];
    $result = $this->db->query("SELECT Id, Configuration FROM cameras");

    while ($row = $result->fetchArray(SQLITE3_ASSOC)) {
        $configurations[$row['Id']] = $row['Configuration'];
    }

    foreach ($configurations as $id => $configuration) {
        try {
            $configuration = json_decode($configuration, true, 512, JSON_THROW_ON_ERROR);
            $configuration[$section][$param] = ($configuration[$section][$param] ?? '') ?: $value;
            $configuration = json_encode($configuration, JSON_THROW_ON_ERROR);
        } catch (JsonException $e) {
            throw new Exception('could not migrate the ' . $section . ' ' . $param . ' of camera #' . $id . ': ' . $e->getMessage());
        }

        $stmt = $this->db->prepare("UPDATE cameras SET Configuration = :configuration WHERE Id = :id");
        $stmt->bindValue(':configuration', $configuration);
        $stmt->bindValue(':id', $id);
        $stmt->execute();
    }

    $this->db->exec("ALTER TABLE settings DROP COLUMN " . $column);
}

/**
 *  Go2rtc API and web interface must only be reachable locally (they are available through nginx: /go2rtc/)
 *  Keep the listen address if it has been customized
 */
$config = yaml_parse_file(GO2RTC_DIR . '/go2rtc.yml');

if ($config === false) {
    throw new Exception('failed to parse ' . GO2RTC_DIR . '/go2rtc.yml');
}

if (empty($config['api']['listen'])) {
    $config['api']['listen'] = '127.0.0.1:1984';

    if (!yaml_emit_file(GO2RTC_DIR . '/go2rtc.yml', $config)) {
        throw new Exception('failed to write ' . GO2RTC_DIR . '/go2rtc.yml');
    }

    (new \Controllers\Go2rtc\Go2rtc())->restart();
}
