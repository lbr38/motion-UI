<?php

namespace Controllers\App;

class Session
{
    /**
     *  Session timeout (seconds)
     */
    private const TIMEOUT = 3600;

    /**
     *  Start the session (if not already active) with secure options
     *  Additional session_start() options can be specified (e.g. 'read_and_close')
     */
    public static function start(array $options = []): void
    {
        if (session_status() !== PHP_SESSION_ACTIVE) {
            session_start(array_merge([
                'cookie_secure'   => (isset($_SERVER['HTTPS']) && $_SERVER['HTTPS'] === 'on'),
                'cookie_httponly' => true,
                'cookie_samesite' => 'Lax',
                // Reject uninitialized session Ids (prevents session fixation with an Id chosen by an attacker)
                'use_strict_mode' => true,
            ], $options));
        }
    }

    /**
     *  Generate a new session Id and delete the old session, to be called when the user logs in
     *  Prevents session fixation: an Id known before authentication can not be used once the user is authenticated
     */
    public static function regenerate(): void
    {
        self::start();

        session_regenerate_id(true);

        session_write_close();
    }

    /**
     *  Update session variables
     *  The session is closed right after being loaded, so it must be reopened to persist any change
     */
    public static function set(array $variables): void
    {
        self::start();

        foreach ($variables as $name => $value) {
            $_SESSION[$name] = $value;
        }

        session_write_close();
    }

    /**
     *  Start and check actual session
     */
    public static function load()
    {
        /**
         *  Start session
         */
        self::start();

        /**
         *  If the user is not authenticated (empty username or role) or if the session has reached the timeout,
         *  then try to authenticate him with his persistent login token ("Remember me"), otherwise redirect to logout page
         */
        if (!self::valid()) {
            if (!\Controllers\User\LoginToken::restore()) {
                header('Location: /logout');
                exit();
            }

            // The new session has been closed after being saved: reopen it
            self::start();
        }

        /**
         *  If the user has been deleted in the meantime, then redirect to logout page
         *  Otherwise refresh its role from the database (persisted in the session when it is closed below)
         */
        if (!self::refreshUser()) {
            header('Location: /logout');
            exit();
        }

        /**
         *  Define the new session start time (or renew the current session)
         */
        $_SESSION['start_time'] = time();

        self::defineRoles();

        /**
         *  Release the session file lock immediately
         *  Otherwise PHP keeps an exclusive lock on the session file for the whole request duration, which serializes all the concurrent
         *  requests of the same user (e.g. slow ajax calls would block every other action of the interface)
         *  Any code that needs to persist new session variables must use Session::set()
         */
        session_write_close();
    }

    /**
     *  Check the actual session, without locking it, without renewing it and without any redirect
     *  Used to authorize the requests to resources served by nginx (see Controllers\App\Auth)
     *  Return true if the user is authenticated
     */
    public static function check(): bool
    {
        // No session cookie: the user is not authenticated (do not create a new session)
        if (empty($_COOKIE[session_name()])) {
            return false;
        }

        // Read the session data and release the session immediately
        self::start(['read_and_close' => true]);

        if (!self::valid()) {
            return false;
        }

        // The user must still exist, and its current role is used (the session is closed: the refreshed role is not persisted)
        if (!self::refreshUser()) {
            return false;
        }

        self::defineRoles();

        return true;
    }

    /**
     *  Return true if the session is authenticated (username and role are set) and has not reached the timeout
     */
    private static function valid(): bool
    {
        if (empty($_SESSION['username']) or empty($_SESSION['role'])) {
            return false;
        }

        if (isset($_SESSION['start_time']) && (time() - $_SESSION['start_time'] > self::TIMEOUT)) {
            return false;
        }

        return true;
    }

    /**
     *  Check that the session user still exists (and is active) and refresh its role from the database
     *  The role is otherwise only read at login: a deleted user would stay logged in and a demoted administrator would
     *  keep the administrator rights until the session timeout
     *  Return false if the user does not exist anymore
     */
    private static function refreshUser(): bool
    {
        if (empty($_SESSION['id'])) {
            return false;
        }

        $userController = new \Controllers\User\User();
        $user = $userController->getActive((int) $_SESSION['id']);

        // User deleted, or Id reused by another user (the username must be the same)
        if ($user === null or $user['Username'] !== $_SESSION['username']) {
            return false;
        }

        $_SESSION['role'] = $user['Role_name'];

        return true;
    }

    /**
     *  Define IS_ADMIN and IS_SUPERADMIN constants from the session role
     */
    private static function defineRoles(): void
    {
        if (!defined('IS_ADMIN')) {
            if ($_SESSION['role'] === 'super-administrator' or $_SESSION['role'] === 'administrator') {
                define('IS_ADMIN', true);
            } else {
                define('IS_ADMIN', false);
            }
        }

        if (!defined('IS_SUPERADMIN')) {
            if ($_SESSION['role'] === 'super-administrator') {
                define('IS_SUPERADMIN', true);
            } else {
                define('IS_SUPERADMIN', false);
            }
        }
    }
}
