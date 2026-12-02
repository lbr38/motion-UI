<?php

namespace Controllers\User;

use Exception;

class Permission
{
    private $model;
    private $userController;

    public function __construct()
    {
        $this->model = new \Models\User\Permission();
        $this->userController = new \Controllers\User\User();
    }

    /**
     *  Get user permissions
     */
    public function get(int $id): array
    {
        $permissions = $this->model->get($id);

        /**
         *  Decode permissions (JSON) and return them
         */
        try {
            $permissions = json_decode($permissions, true, 512, JSON_THROW_ON_ERROR);
            return $permissions;
        } catch (Exception $e) {
            throw new Exception('error decoding permissions: ' . $e->getMessage());
        }
    }

    /**
     *  Return the Ids of the cameras the current user (session) is allowed to access
     *  Not to be used for administrators, who can access all cameras
     */
    public function getCurrentUserCamerasAccess(): array
    {
        if (empty($_SESSION['id'])) {
            return [];
        }

        try {
            $permissions = $this->get($_SESSION['id']);
        } catch (Exception $e) {
            return [];
        }

        if (empty($permissions['cameras_access']) or !is_array($permissions['cameras_access'])) {
            return [];
        }

        return array_values(array_map('intval', $permissions['cameras_access']));
    }

    /**
     *  Return true if the current user (session) is allowed to access the specified camera
     *  Administrators can access all cameras, other users only the cameras they have been granted access to
     */
    public function hasCameraAccess(int $cameraId): bool
    {
        if (IS_ADMIN) {
            return true;
        }

        return in_array($cameraId, $this->getCurrentUserCamerasAccess(), true);
    }

    /**
     *  Set user permissions
     */
    private function set(int $id, string $permissions): void
    {
        $this->model->set($id, $permissions);
    }

    /**
     *  Delete user permissions
     */
    public function delete(int $id): void
    {
        $this->model->delete($id);
    }

    /**
     *  Grant camera access to user
     */
    public function grantCameraAccess(int $id, array $cameras = []): void
    {
        $permissions = ['cameras_access' => []];

        if (!IS_ADMIN) {
            throw new Exception(__('You are not allowed to execute this action.'));
        }

        /**
         *  Check that user exists
         */
        if (!$this->userController->existsId($id)) {
            throw new Exception(__('User does not exist'));
        }

        try {
            /**
             *  Get current user permissions
             */
            $permissions = $this->get($id);

            /**
             *  Grant access to selected cameras
             */
            $permissions['cameras_access'] = $cameras;

            /**
             *  Encode permissions (JSON)
             */
            try {
                $permissions = json_encode($permissions, JSON_THROW_ON_ERROR);
            } catch (Exception $e) {
                throw new Exception('could not write permissions: ' . $e->getMessage());
            }

            /**
             *  Set permissions in database
             */
            $this->set($id, $permissions);
        } catch (Exception $e) {
            throw new Exception(sprintf(__('Could not grant camera access: %s'), $e->getMessage()));
        }
    }
}
