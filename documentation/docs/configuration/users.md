Users are managed from the **USERSPACE** panel: click the :material-menu: menu icon at the top right of the page, then ``USERSPACE``.

## Roles

| Role | Description |
|---|---|
| Super-administrator | The default ``admin`` user. Has all the permissions and can also manage the other administrators. This user cannot be deleted. |
| Administrator | Has access to all the cameras, pages and settings. Can manage the ``Usage (viewer)`` users. |
| Usage (viewer) | Only has access to the cameras granted by an administrator, see below. |

For the cameras they have access to, the ``Usage (viewer)`` users can:

- watch the live stream and move the camera (PTZ)
- watch the timelapse
- watch and download the media files of the events

They cannot delete media files, change settings, start or stop motion detection or access the statistics.


## Create a user

In the ``CREATE USER`` section (administrators only):

**Step 1:** Specify the username and select the role.

**Step 2:** Click the ``+`` button.

**Step 3:** In the ``CURRENT USERS`` section, click the :material-refresh: icon of the user to generate a password. The password is displayed once: copy it and send it to the user.

The user can then change this password from their own **USERSPACE** panel.


## Grant access to cameras

By default, a new ``Usage (viewer)`` user does not have access to any camera.

**Step 1:** In the ``CURRENT USERS`` section, click the ``Edit permissions`` button of the user.

**Step 2:** Select the cameras the user can access.

**Step 3:** Click the ``Save`` button.


## Reset a password or delete a user

In the ``CURRENT USERS`` section:

- Click the :material-refresh: icon to generate a new password.
- Click the :material-delete: icon to delete the user.

Only the ``admin`` user can reset the password of another administrator or delete it. The password of the ``admin`` user cannot be reset this way, make sure to keep it safe.


## Personal information and password

Each user can edit their first name, last name, email address and password from their **USERSPACE** panel. The email addresses are suggested when configuring the recipients of the [camera monitoring](camera-settings.md#monitoring).

!!! warning
    Change the default password of the ``admin`` user after the first login.


## Stay logged in

By default, a user is logged out after one hour of inactivity.

Check ``Remember me`` on the login page to stay logged in on a device. The login is kept as long as the device is used at least once every 30 days.

To log out, use one of these buttons in the ``LOGOUT`` section of the **USERSPACE** panel:

- ``Logout``: log out of the current device.
- ``Log out of all devices``: log out of all the devices remembered at login, including the current one. Use it if you have lost a device.

Changing the password also logs out the remembered devices.
