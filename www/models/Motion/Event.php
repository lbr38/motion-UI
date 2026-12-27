<?php

namespace Models\Motion;

use Exception;

class Event extends \Models\Model
{
    public function __construct()
    {
        $this->getConnection('main');
    }

    /**
     *  Get events details for the specified date, with offset
     *  It is possible to add an offset to the request
     */
    public function getByDate(string $date, bool $withOffset, int $offset)
    {
        $events = [];

        $query = "SELECT * FROM motion_events WHERE Date_start = :date ORDER BY Time_start DESC";

        /**
         *  If offset is specified
         */
        if ($withOffset) {
            $query .= " LIMIT 10 OFFSET :offset";
        }

        /**
         *  Prepare query
         */
        $stmt = $this->db->prepare($query);
        $stmt->bindValue(':date', $date);
        $stmt->bindValue(':offset', $offset);
        $result = $stmt->execute();

        while ($row = $result->fetchArray(SQLITE3_ASSOC)) {
            $events[] = $row;
        }

        return $events;
    }

    /**
     *  Get events details for the specified date and camera(s)
     */
    public function getByDateAndCamera(string $date, array $cameras, bool $withOffset, int $offset): array
    {
        $data = [];

        // No camera, no event
        if (empty($cameras)) {
            return $data;
        }

        $query = "SELECT * FROM motion_events WHERE Date_start = :date AND Camera_id IN (" . implode(',', array_map('intval', $cameras)) . ") ORDER BY Time_start DESC";

        // If offset is specified
        if ($withOffset) {
            $query .= " LIMIT 10 OFFSET :offset";
        }

        $stmt = $this->db->prepare($query);
        $stmt->bindValue(':date', $date);
        $stmt->bindValue(':offset', $offset);
        $result = $stmt->execute();

        while ($row = $result->fetchArray(SQLITE3_ASSOC)) {
            $data[] = $row;
        }

        return $data;
    }

    /**
     *  Get the Ids of the cameras having events on the specified date, including the cameras that have been deleted since
     */
    public function getCamerasIdsByDate(string $date): array
    {
        $id = [];

        $stmt = $this->db->prepare("SELECT DISTINCT Camera_id FROM motion_events WHERE Date_start = :date");
        $stmt->bindValue(':date', $date);
        $result = $stmt->execute();

        while ($row = $result->fetchArray(SQLITE3_ASSOC)) {
            $id[] = $row['Camera_id'];
        }

        return $id;
    }

    /**
     *  Get the last date having events before the specified date, for the specified cameras or for all cameras (null)
     *  Return an empty string if there is none
     */
    public function getPreviousDate(string $date, array|null $cameras = null): string
    {
        $query = "SELECT MAX(Date_start) AS Date FROM motion_events WHERE Date_start < :date";

        if ($cameras !== null) {
            $query .= " AND Camera_id IN (" . implode(',', array_map('intval', $cameras)) . ")";
        }

        $stmt = $this->db->prepare($query);
        $stmt->bindValue(':date', $date);
        $result = $stmt->execute();

        return $result->fetchArray(SQLITE3_ASSOC)['Date'] ?? '';
    }

    /**
     *  Return events between dates
     */
    public function getBetweenDate(string $dateStart, string $dateEnd)
    {
        $events = [];

        $stmt = $this->db->prepare("SELECT DISTINCT Date_start
        FROM motion_events
        WHERE Date_start BETWEEN :dateStart AND :dateEnd 
        ORDER BY Date_start DESC");
        $stmt->bindValue(':dateStart', $dateStart);
        $stmt->bindValue(':dateEnd', $dateEnd);
        $result = $stmt->execute();

        while ($row = $result->fetchArray(SQLITE3_ASSOC)) {
            $events[] = $row;
        }

        return $events;
    }

    /**
     *  Return all events details before the specified date
     */
    public function getDetailsBeforeDate(string $date)
    {
        $events = [];

        $stmt = $this->db->prepare("SELECT motion_events.*,
        motion_events_files.Id as FileId,
        motion_events_files.Size,
        motion_events_files.File
        FROM motion_events
        LEFT JOIN motion_events_files
        ON motion_events.Motion_id_event = motion_events_files.Motion_id_event
        WHERE Date_start < :date");
        $stmt->bindValue(':date', $date);
        $result = $stmt->execute();

        while ($row = $result->fetchArray(SQLITE3_ASSOC)) {
            $events[] = $row;
        }

        return $events;
    }

    /**
     *  Return event short Id from full Id
     */
    public function getEventIdShort(string $motionEventId)
    {
        $eventIdShort = '';

        $stmt = $this->db->prepare("SELECT Motion_id_event_short FROM motion_events WHERE Motion_id_event = :id");
        $stmt->bindValue(':id', $motionEventId);
        $result = $stmt->execute();

        while ($row = $result->fetchArray(SQLITE3_ASSOC)) {
            $eventIdShort = $row['Motion_id_event_short'];
        }

        return $eventIdShort;
    }

    /**
     *  Get files recorded for the specified motion event Id
     */
    public function getFilesByMotionEventId(string $motionEventId)
    {
        $files = [];

        $stmt = $this->db->prepare("SELECT *
        FROM motion_events_files
        WHERE Motion_id_event = :eventId");
        $stmt->bindValue(':eventId', $motionEventId);
        $result = $stmt->execute();

        while ($row = $result->fetchArray(SQLITE3_ASSOC)) {
            $files[] = $row;
        }

        return $files;
    }

    /**
     *  Get files recorded for the specified date and camera Id
     */
    public function getFilesByDateAndCamera(string $date, int $cameraId): array
    {
        $data = [];

        $stmt = $this->db->prepare("SELECT *
        FROM motion_events_files
        LEFT JOIN motion_events
        ON motion_events.Motion_id_event = motion_events_files.Motion_id_event
        WHERE Date_start = :date AND Camera_id = :cameraId");
        $stmt->bindValue(':date', $date);
        $stmt->bindValue(':cameraId', $cameraId);
        $result = $stmt->execute();

        while ($row = $result->fetchArray(SQLITE3_ASSOC)) {
            $data[] = $row;
        }

        return $data;
    }

    /**
     *  Get files recorded for the specified date
     */
    public function getFilesByDate(string $date)
    {
        $files = [];

        $stmt = $this->db->prepare("SELECT *
        FROM motion_events_files
        LEFT JOIN motion_events
        ON motion_events.Motion_id_event = motion_events_files.Motion_id_event
        WHERE Date_start = :date");
        $stmt->bindValue(':date', $date);
        $result = $stmt->execute();

        while ($row = $result->fetchArray(SQLITE3_ASSOC)) {
            $files[] = $row;
        }

        return $files;
    }

    /**
     *  Return events start date and time, with their recorded files count, between dates (included)
     */
    public function getBetweenDateWithFilesCount(string $dateStart, string $dateEnd): array
    {
        $data = [];

        $stmt = $this->db->prepare("SELECT motion_events.Date_start, motion_events.Time_start, COUNT(motion_events_files.Id) AS Files_count
        FROM motion_events
        LEFT JOIN motion_events_files
        ON motion_events_files.Motion_id_event = motion_events.Motion_id_event
        WHERE motion_events.Date_start BETWEEN :dateStart AND :dateEnd
        GROUP BY motion_events.Id");
        $stmt->bindValue(':dateStart', $dateStart);
        $stmt->bindValue(':dateEnd', $dateEnd);
        $result = $stmt->execute();

        while ($row = $result->fetchArray(SQLITE3_ASSOC)) {
            $data[] = $row;
        }

        return $data;
    }

    /**
     *  Get path of a file from its Id
     */
    public function getFilePath($fileId)
    {
        $filePath = '';

        $stmt = $this->db->prepare("SELECT File FROM motion_events_files WHERE Id = :fileId");
        $stmt->bindValue(':fileId', $fileId);
        $result = $stmt->execute();

        while ($row = $result->fetchArray(SQLITE3_ASSOC)) {
            $filePath = $row['File'];
        }

        return $filePath;
    }

    /**
     *  Check if event exists
     */
    public function exists(string $motionEventId)
    {
        $stmt = $this->db->prepare("SELECT Id FROM motion_events WHERE Motion_id_event = :id");
        $stmt->bindValue(':id', $motionEventId);
        $result = $stmt->execute();

        if ($this->db->isempty($result) === true) {
            return false;
        }

        return true;
    }

    /**
     *  Add a new event in database
     */
    public function new(string $motionEventId, int $motionEventIdShort, string $dateStart, string $timeStart, int $cameraId)
    {
        $stmt = $this->db->prepare("INSERT INTO motion_events (Motion_id_event, Motion_id_event_short, Date_start, Time_start, Camera_id, Status, Seen) VALUES (:id, :idShort, :dateStart, :timeStart, :cameraId, 'processing', 'false')");
        $stmt->bindValue(':id', $motionEventId);
        $stmt->bindValue(':idShort', $motionEventIdShort);
        $stmt->bindValue(':dateStart', $dateStart);
        $stmt->bindValue(':timeStart', $timeStart);
        $stmt->bindValue(':cameraId', $cameraId);
        $stmt->execute();
    }

    /**
     *  End an event
     */
    public function end(string $motionEventId)
    {
        $stmt = $this->db->prepare("UPDATE motion_events SET Status = 'done', Date_end = :dateEnd, Time_end = :timeEnd WHERE Motion_id_event = :id AND Status = 'processing'");
        $stmt->bindValue(':id', $motionEventId);
        $stmt->bindValue(':dateEnd', date('Y-m-d'));
        $stmt->bindValue(':timeEnd', date('H:i:s'));
        $stmt->execute();
    }

    /**
     *  End the events that are still in progress, of the specified camera or of all cameras
     *  Their end date is unknown, so it remains empty
     */
    public function endInterrupted(int|null $cameraId = null): void
    {
        $query = "UPDATE motion_events SET Status = 'done' WHERE Status = 'processing'";

        if ($cameraId !== null) {
            $query .= " AND Camera_id = :cameraId";
        }

        $stmt = $this->db->prepare($query);

        if ($cameraId !== null) {
            $stmt->bindValue(':cameraId', $cameraId);
        }

        $stmt->execute();
    }

    /**
     *  Acquit all events
     */
    public function acquitAll(array $cameras = [])
    {
        $query = "UPDATE motion_events SET Seen = 'true'";

        // If cameras are specified, only acquit their events
        if (!empty($cameras)) {
            $query .= " WHERE Camera_id IN (" . implode(',', array_map('intval', $cameras)) . ")";
        }

        $stmt = $this->db->prepare($query);
        $stmt->execute();
    }

    /**
     *  Mark an event as seen
     */
    public function seen(int $id)
    {
        $stmt = $this->db->prepare("UPDATE motion_events SET Seen = 'true' WHERE Id = :id");
        $stmt->bindValue(':id', $id);
        $stmt->execute();
    }

    /**
     *  Return total unseen events count
     */
    public function getUnseenCount(int|null $cameraId = null)
    {
        $count = 0;

        if (!empty($cameraId)) {
            $query = "SELECT COUNT(*) as Count FROM motion_events WHERE Seen = 'false' AND Camera_id = :cameraId";
        } else {
            $query = "SELECT COUNT(*) as Count FROM motion_events WHERE Seen = 'false'";
        }

        $stmt = $this->db->prepare($query);
        $stmt->bindValue(':cameraId', $cameraId);
        $result = $stmt->execute();

        while ($row = $result->fetchArray(SQLITE3_ASSOC)) {
            $count = $row['Count'];
        }

        return $count;
    }

    /**
     *  Attach a file to an event
     */
    public function attachFile(string $motionEventId, string $file, string $fileSize, int $width, int $height, int $fps, int|null $duration, int $changed_pixels)
    {
        $stmt = $this->db->prepare("INSERT INTO motion_events_files (File, Size, Width, Height, Fps, Duration, Changed_pixels, Motion_id_event) VALUES (:file, :fileSize, :width, :height, :fps, :duration, :changed_pixels, :id)");
        $stmt->bindValue(':file', $file);
        $stmt->bindValue(':fileSize', $fileSize);
        $stmt->bindValue(':width', $width);
        $stmt->bindValue(':height', $height);
        $stmt->bindValue(':fps', $fps);
        $stmt->bindValue(':duration', $duration);
        $stmt->bindValue(':changed_pixels', $changed_pixels);
        $stmt->bindValue(':id', $motionEventId);
        $stmt->execute();
    }
}
