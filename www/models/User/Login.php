<?php

namespace Models\User;

use Exception;

class Login extends \Models\Model
{
    public function __construct()
    {
        $this->getConnection('main');
    }

    /**
     *  Add a failed login attempt
     */
    public function addFailedAttempt(string $username, string $ip, int $timestamp): void
    {
        try {
            $stmt = $this->db->prepare("INSERT INTO login_attempts (Username, Ip, Timestamp) VALUES (:username, :ip, :timestamp)");
            $stmt->bindValue(':username', $username);
            $stmt->bindValue(':ip', $ip);
            $stmt->bindValue(':timestamp', $timestamp);
            $stmt->execute();
        } catch (Exception $e) {
            $this->db->logError($e->getMessage());
        }
    }

    /**
     *  Count the failed login attempts for a username from an IP address, since the specified timestamp
     */
    public function countFailedAttempts(string $username, string $ip, int $since): int
    {
        try {
            $stmt = $this->db->prepare("SELECT COUNT(*) AS Count FROM login_attempts
            WHERE Username = :username
            AND Ip = :ip
            AND Timestamp >= :since");
            $stmt->bindValue(':username', $username);
            $stmt->bindValue(':ip', $ip);
            $stmt->bindValue(':since', $since);
            $result = $stmt->execute();
        } catch (Exception $e) {
            $this->db->logError($e->getMessage());
            return 0;
        }

        $row = $result->fetchArray(SQLITE3_ASSOC);

        return (int) ($row['Count'] ?? 0);
    }

    /**
     *  Delete the failed login attempts of a username from an IP address (after a successful login)
     */
    public function clearFailedAttempts(string $username, string $ip): void
    {
        try {
            $stmt = $this->db->prepare("DELETE FROM login_attempts WHERE Username = :username AND Ip = :ip");
            $stmt->bindValue(':username', $username);
            $stmt->bindValue(':ip', $ip);
            $stmt->execute();
        } catch (Exception $e) {
            $this->db->logError($e->getMessage());
        }
    }

    /**
     *  Delete the failed login attempts older than the specified timestamp
     */
    public function cleanFailedAttempts(int $before): void
    {
        try {
            $stmt = $this->db->prepare("DELETE FROM login_attempts WHERE Timestamp < :before");
            $stmt->bindValue(':before', $before);
            $stmt->execute();
        } catch (Exception $e) {
            $this->db->logError($e->getMessage());
        }
    }
}
