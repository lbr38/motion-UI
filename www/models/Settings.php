<?php

namespace Models;

class Settings extends Model
{
    public function __construct()
    {
        $this->getConnection('main');
    }

    /**
     *  Return global settings
     */
    public function get()
    {
        $settings = [];

        $result = $this->db->query("SELECT * FROM settings");

        while ($row = $result->fetchArray(SQLITE3_ASSOC)) {
            $settings = $row;
        }

        return $settings;
    }

    /**
     *  Edit global settings
     */
    public function edit(string $streamDefaultTechnology)
    {
        $stmt = $this->db->prepare("UPDATE Settings SET
        Stream_default_technology = :streamDefaultTechnology");

        $stmt->bindValue(':streamDefaultTechnology', $streamDefaultTechnology);
        $stmt->execute();
    }
}
