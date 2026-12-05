<?php

namespace Models\User;

use Exception;

class LoginToken extends \Models\Model
{
    public function __construct()
    {
        $this->getConnection('main');
    }

    /**
     *  Add a persistent login token
     *  Return false if the token could not be added
     */
    public function add(string $selector, string $hash, int $userId, int $expiration): bool
    {
        try {
            $stmt = $this->db->prepare("INSERT INTO login_tokens (Selector, Hash, User_id, Expiration) VALUES (:selector, :hash, :userId, :expiration)");
            $stmt->bindValue(':selector', $selector);
            $stmt->bindValue(':hash', $hash);
            $stmt->bindValue(':userId', $userId);
            $stmt->bindValue(':expiration', $expiration);
            $stmt->execute();
        } catch (Exception $e) {
            $this->db->logError($e->getMessage());
            return false;
        }

        return true;
    }

    /**
     *  Return the non-expired token matching the specified selector, or null if there is none
     */
    public function get(string $selector, int $now): array|null
    {
        try {
            $stmt = $this->db->prepare("SELECT Hash, User_id FROM login_tokens WHERE Selector = :selector AND Expiration >= :now");
            $stmt->bindValue(':selector', $selector);
            $stmt->bindValue(':now', $now);
            $result = $stmt->execute();
        } catch (Exception $e) {
            $this->db->logError($e->getMessage());
            return null;
        }

        $row = $result->fetchArray(SQLITE3_ASSOC);

        return $row === false ? null : $row;
    }

    /**
     *  Update the expiration of the token matching the specified selector
     */
    public function updateExpiration(string $selector, int $expiration): void
    {
        try {
            $stmt = $this->db->prepare("UPDATE login_tokens SET Expiration = :expiration WHERE Selector = :selector");
            $stmt->bindValue(':expiration', $expiration);
            $stmt->bindValue(':selector', $selector);
            $stmt->execute();
        } catch (Exception $e) {
            $this->db->logError($e->getMessage());
        }
    }

    /**
     *  Delete the token matching the specified selector
     */
    public function delete(string $selector): void
    {
        try {
            $stmt = $this->db->prepare("DELETE FROM login_tokens WHERE Selector = :selector");
            $stmt->bindValue(':selector', $selector);
            $stmt->execute();
        } catch (Exception $e) {
            $this->db->logError($e->getMessage());
        }
    }

    /**
     *  Delete all the tokens of a user, except the token matching the specified selector (if not empty)
     */
    public function deleteUserTokens(int $userId, string $exceptSelector = ''): void
    {
        try {
            $stmt = $this->db->prepare("DELETE FROM login_tokens WHERE User_id = :userId AND Selector != :exceptSelector");
            $stmt->bindValue(':userId', $userId);
            $stmt->bindValue(':exceptSelector', $exceptSelector);
            $stmt->execute();
        } catch (Exception $e) {
            $this->db->logError($e->getMessage());
        }
    }

    /**
     *  Delete the tokens that expired before the specified timestamp
     */
    public function clean(int $before): void
    {
        try {
            $stmt = $this->db->prepare("DELETE FROM login_tokens WHERE Expiration < :before");
            $stmt->bindValue(':before', $before);
            $stmt->execute();
        } catch (Exception $e) {
            $this->db->logError($e->getMessage());
        }
    }
}
