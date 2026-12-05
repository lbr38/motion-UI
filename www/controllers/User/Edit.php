<?php
namespace Controllers\User;

use Exception;
use Controllers\App\Session;
use Controllers\Utils\Validate;
use Controllers\Utils\Random;

class Edit extends User
{
    public function __construct()
    {
        parent::__construct();
        $this->model = new \Models\User\Edit();
    }

    /**
     *  Edit user personal informations
     */
    public function edit(int $id, string $firstName = '', string $lastName = '', string $email = ''): void
    {
        $firstName = Validate::string($firstName);
        $lastName  = Validate::string($lastName);
        $email     = Validate::string($email);

        /**
         *  Check that email is a valid email address
         */
        if (!empty($email)) {
            if (!Validate::email($email)) {
                throw new Exception(__('Invalid email address format'));
            }
        }

        /**
         *  Check that user exists
         */
        if (!$this->existsId($id)) {
            throw new Exception(__('User does not exist'));
        }

        /**
         *  Update informations in database
         */
        $this->model->edit($id, $firstName, $lastName, $email);

        /**
         *  Update sessions variables with new values
         */
        Session::set([
            'first_name' => $firstName,
            'last_name'  => $lastName,
            'email'      => $email,
        ]);
    }

    /**
     *  Update user password in database
     *  Also revoke the persistent login tokens of the user ("Remember me"): only the token of the current device is kept, when the
     *  user changes his own password
     */
    private function updatePassword(int $id, string $hashedPassword): void
    {
        $this->model->updatePassword($id, $hashedPassword);

        LoginToken::revokeUser($id, $id == ($_SESSION['id'] ?? null));
    }

    /**
     *  Reset user password
     */
    public function resetPassword(string $id): string
    {
        if (!IS_ADMIN) {
            throw new Exception(__('You are not allowed to execute this action.'));
        }

        if (!$this->existsId($id)) {
            throw new Exception(__('Specified user does not exist'));
        }

        /**
         *  Get username
         */
        $username = $this->getUsernameById($id);
        $role = $this->getRoleById($id);

        /**
         *  Super-administrator password cannot be reset
         */
        if ($role == 1) {
            throw new Exception(__('You are not allowed to reset a super-administrator password'));
        }

        /**
         *  If the current user is not a superadmin (he's only an admin), then he cannot reset password of another admin
         */
        if (!IS_SUPERADMIN) {
            if ($role == 2) {
                throw new Exception(__('You are not allowed to reset password of another administrator'));
            }
        }

        /**
         *  Generating a new password
         */
        $password = Random::strongString(32);

        /**
         *  Hashing password with salt
         */
        $hashedPassword = password_hash($password, PASSWORD_BCRYPT);

        if ($hashedPassword === false) {
            throw new Exception(sprintf(__('Error while creating a new password for user %s'), $username));
        }

        /**
         *  Adding new hashed password in database
         */
        $this->updatePassword($id, $hashedPassword);

        /**
         *  Return new password
         */
        return $password;
    }

    /**
     *  Changing user password
     */
    public function changePassword(int $id, string $actualPassword, string $newPassword, string $newPasswordRetype): void
    {
        /**
         *  Check that user exists
         */
        if ($this->existsId($id) === false) {
            throw new Exception(__('User does not exist'));
        }

        /**
         *  Check that the provided Id matches the current user Id (in session)
         */
        if ($id != $_SESSION['id']) {
            throw new Exception(__('You are not allowed to change password of another user'));
        }

        /**
         *  Check that the actual password is valid
         */
        $this->checkUsernamePwd($id, $actualPassword);

        /**
         *  Now checking that actual password matches actual password in database
         */

        /**
         *  Get actual hashed password in database
         */
        $actualPasswordHashed = $this->getHashedPasswordFromDb($id);

        /**
         *  If result is empty then it is anormal
         */
        if (empty($actualPasswordHashed)) {
            throw new Exception(__('An error occurred while checking user password'));
        }

        /**
         *  Check that new specified password and its retype are the same
         */
        if ($newPassword !== $newPasswordRetype) {
            throw new Exception(__('New password and password re-type are different'));
        }

        /**
         *  Check that new specified password is different that the actual one in database
         */
        if (password_verify($newPassword, $actualPasswordHashed)) {
            throw new Exception(__('New password must be different from the current one'));
        }

        /**
         *  Hashing new password
         */
        $newPasswordHashed = password_hash($newPassword, PASSWORD_BCRYPT);

        /**
         *  Update in database
         */
        $this->updatePassword($id, $newPasswordHashed);
    }
}
