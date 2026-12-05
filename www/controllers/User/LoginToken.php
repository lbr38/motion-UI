<?php

namespace Controllers\User;

use Controllers\App\Session;

/**
 *  Persistent login tokens ("Remember me")
 *  When the user checks "Remember me" at login, a token is stored in a cookie as "selector:validator":
 *  - the selector identifies the token in database
 *  - only the SHA-256 hash of the validator is stored in database, so that a database leak does not allow to log in
 *  When the session has expired, the token authenticates the user again without asking for the password (see Session::load())
 *  A token expires after LIFETIME seconds without being used, and is revoked at logout, when the user password is changed and when
 *  the user is deleted
 *  The Android app checks "Remember me" by itself when the login form provides it: it then does not store the user password anymore
 */
class LoginToken
{
    /**
     *  Validity of a token after its last use (seconds)
     */
    private const LIFETIME = 2592000; // 30 days

    /**
     *  Create a token for the specified user and set the cookie
     */
    public static function create(int $userId): void
    {
        $model = new \Models\User\LoginToken();

        $selector   = bin2hex(random_bytes(12));
        $validator  = bin2hex(random_bytes(32));
        $expiration = time() + self::LIFETIME;

        if ($model->add($selector, hash('sha256', $validator), $userId, $expiration)) {
            self::setCookie($selector . ':' . $validator, $expiration);
        }
    }

    /**
     *  Authenticate the user with the token of the cookie, in a new session
     *  Return true if the user has been authenticated
     */
    public static function restore(): bool
    {
        $token = self::getCookieToken();

        if ($token === null) {
            return false;
        }

        [$selector, $validator] = $token;

        $model = new \Models\User\LoginToken();
        $now = time();

        // Delete the expired tokens
        $model->clean($now);

        $row = $model->get($selector, $now);

        // Unknown or expired token
        if ($row === null) {
            self::deleteCookie();
            return false;
        }

        // Wrong validator: the token may have been forged, revoke it
        if (!hash_equals($row['Hash'], hash('sha256', $validator))) {
            $model->delete($selector);
            self::deleteCookie();
            return false;
        }

        // The user must still exist and be active
        $userController = new User();
        $userId = (int) $row['User_id'];

        if ($userController->getActive($userId) === null) {
            $model->delete($selector);
            self::deleteCookie();
            return false;
        }

        $informations = $userController->get($userId);

        /**
         *  Start a new session (new session Id, without the data of the expired session) and save the user informations in it
         */
        Session::start();
        $_SESSION = [];
        Session::regenerate();
        Session::set([
            'username'   => $informations['Username'],
            'id'         => $informations['userId'],
            'role'       => $informations['Role_name'],
            'first_name' => $informations['First_name'],
            'last_name'  => $informations['Last_name'],
            'email'      => $informations['Email'],
            'type'       => 'local',
            'start_time' => $now,
        ]);

        // Extend the token validity
        $expiration = $now + self::LIFETIME;
        $model->updateExpiration($selector, $expiration);
        self::setCookie($selector . ':' . $validator, $expiration);

        return true;
    }

    /**
     *  Revoke the token of the cookie (logout of the current device)
     */
    public static function revoke(): void
    {
        $token = self::getCookieToken();

        if ($token !== null) {
            $model = new \Models\User\LoginToken();
            $model->delete($token[0]);
        }

        // Delete the cookie, even if its value is invalid
        if (isset($_COOKIE[self::cookieName()])) {
            self::deleteCookie();
        }
    }

    /**
     *  Revoke all the tokens of the specified user (logout of all devices)
     *  If $keepCurrent is true, the token of the cookie (current device) is kept
     */
    public static function revokeUser(int $userId, bool $keepCurrent = false): void
    {
        $exceptSelector = '';

        if ($keepCurrent) {
            $token = self::getCookieToken();

            if ($token !== null) {
                $exceptSelector = $token[0];
            }
        }

        $model = new \Models\User\LoginToken();
        $model->deleteUserTokens($userId, $exceptSelector);
    }

    /**
     *  Return the cookie name
     *  Cookies are not isolated by port: the name includes the port of the requested host (if any), so that the tokens of several
     *  motion-UI instances served on the same host with different ports do not overwrite each other
     */
    private static function cookieName(): string
    {
        $port = parse_url('http://' . ($_SERVER['HTTP_HOST'] ?? ''), PHP_URL_PORT);

        return 'motionui_remember' . (is_int($port) ? '_' . $port : '');
    }

    /**
     *  Return the selector and the validator of the cookie token, or null if there is no cookie or if its value is invalid
     */
    private static function getCookieToken(): array|null
    {
        $value = $_COOKIE[self::cookieName()] ?? '';

        if (!is_string($value) or !preg_match('/^([a-f0-9]{24}):([a-f0-9]{64})$/', $value, $matches)) {
            return null;
        }

        return [$matches[1], $matches[2]];
    }

    /**
     *  Set the cookie
     */
    private static function setCookie(string $value, int $expiration): void
    {
        setcookie(self::cookieName(), $value, [
            'expires'  => $expiration,
            'path'     => '/',
            'secure'   => (isset($_SERVER['HTTPS']) && $_SERVER['HTTPS'] === 'on'),
            'httponly' => true,
            'samesite' => 'Lax',
        ]);
    }

    /**
     *  Delete the cookie
     */
    private static function deleteCookie(): void
    {
        self::setCookie('', time() - 3600);

        unset($_COOKIE[self::cookieName()]);
    }
}
