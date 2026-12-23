<?php
namespace Controllers\User;

use Controllers\App\Session;
use Controllers\Utils\Validate;
use Exception;
use Throwable;

class Login extends User
{
    /**
     *  Maximum number of failed local authentications for a username from an IP address, during the specified period
     */
    private const MAX_FAILED_LOGINS = 10;
    private const FAILED_LOGINS_PERIOD = 15; // minutes

    /**
     *  Login local user
     *  If $remember is true, a persistent login token is also created ("Remember me")
     */
    public function login(string $username, string $password, bool $remember = false): void
    {
        $loginModel = new \Models\User\Login();
        $ip = $_SERVER['REMOTE_ADDR'] ?? '';
        $since = time() - (self::FAILED_LOGINS_PERIOD * 60);

        try {
            $username = Validate::string($username);

            // Clean up expired failed login attempts
            $loginModel->cleanFailedAttempts($since);

            // Refuse authentication if too many failed attempts have been made recently (prevents brute force)
            if ($loginModel->countFailedAttempts($username, $ip, $since) >= self::MAX_FAILED_LOGINS) {
                $tooManyAttempts = true;
                throw new Exception('Too many failed attempts');
            }

            /**
             *  Get user Id from username
             */
            $id = $this->getIdByUsername($username);

            /**
             *  If no matching user has been found, throw an exception
             */
            if (empty($id)) {
                throw new Exception(__('Unknown login'));
            }

            /**
             *  Checking in database that username/password couple is matching
             */
            $this->checkUsernamePwd($id, $password);

            /**
             *  Getting all user informations in datbase
             */
            $informations = $this->get($id);

            // Successful authentication: forget the previous failed attempts
            $loginModel->clearFailedAttempts($username, $ip);

            // Generate a new session Id now that the user is authenticated (prevents session fixation)
            Session::regenerate();

            /**
             *  Saving user informations in session variables
             */
            Session::set([
                'username'   => $username,
                'id'         => $informations['userId'],
                'role'       => $informations['Role_name'],
                'first_name' => $informations['First_name'],
                'last_name'  => $informations['Last_name'],
                'email'      => $informations['Email'],
                'type'       => 'local',
            ]);

            /**
             *  Create a persistent login token if the user asked to be remembered
             *  The user is authenticated at this point: an error here must not be reported as an authentication failure
             */
            if ($remember) {
                try {
                    LoginToken::create($informations['userId']);
                } catch (Throwable $e) {
                    // The user will have to log in again when the session expires
                }
            }

            /**
             *  Delete 'logout' cookie if it exists
             */
            if (isset($_COOKIE['logout'])) {
                unset($_COOKIE['logout']);
                setcookie('logout', '', time() - 3600, '/');
            }

            /**
             *  If a '.homepage' file exists then redirect to the specified URI
             */
            if (file_exists(DATA_DIR . '/.homepage')) {
                header('Location: /' . trim(file_get_contents(DATA_DIR . '/.homepage')));
                exit();
            }

            /**
             *  If an 'origin' cookie exists then redirect the user to the specified URI (only a local path)
             */
            if (!empty($_COOKIE['origin']) and self::localPath($_COOKIE['origin'])) {
                if ($_COOKIE['origin'] != '/logout') {
                    header('Location: ' . $_COOKIE['origin']);
                    exit();
                }
            }

            /**
             *  Else redirect to default page '/'
             */
            header('Location: /');

            exit();
        } catch (Exception $e) {
            // Record the failed attempt
            $loginModel->addFailedAttempt($username, $ip, time());

            if (isset($tooManyAttempts)) {
                throw new Exception(sprintf(__('Too many failed login attempts, please try again in %d minutes'), self::FAILED_LOGINS_PERIOD));
            }

            /**
             *  Throw back an exception with generic message to display on login page
             */
            throw new Exception(__('Invalid login and/or password'));
        }
    }

    /**
     *  Return true if the specified URI is a local path of the application
     *  Prevents redirecting the user to another site (e.g. '//evil.com', '/\\evil.com')
     */
    private static function localPath(string $uri): bool
    {
        return (bool) preg_match('#^/(?![/\\\\])[a-zA-Z0-9/_.~%-]*$#', $uri);
    }
}
