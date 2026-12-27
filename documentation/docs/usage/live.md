The **Cameras and stream** page displays the live stream of all the cameras you have access to.

## Organize the cameras

- **Number of cameras per row**: use the grid buttons at the top of the page to display 2, 3 or 4 cameras per row. This choice is only saved in your browser.
- **Order**: drag and drop a camera to move it (administrators only).
- **Size**: drag the left or right edge of a camera to resize it (administrators only).

The order and the size of the cameras are the same for all users.


## Camera controls

Hover over a camera with the mouse to display its controls, or tap on it on a mobile device. Depending on the camera and its settings, the following buttons are available:

| Button | Description |
|---|---|
| :material-image-multiple: ``Camera timelapse`` | Open the timelapse of the camera. Only if [timelapse](timelapse.md) is enabled. |
| :material-arrow-all: ``Move camera`` | Display the PTZ controls, see below. Only if ONVIF is enabled. |
| :material-volume-high: ``Mute/Unmute`` | Turn the sound on or off. Only for ``rtsp://`` cameras using MSE or WebRTC. |
| :material-video: ``Disable stream`` | Stop displaying the live stream of the camera, for all users (administrators only). Motion detection and timelapse are not affected. |
| :material-fullscreen: ``Fullscreen`` | Display the camera in full screen. |

If the live stream does not work, see [Troubleshooting](../administration/troubleshooting.md#live-stream).


## Move a camera (PTZ)

If your camera is motorized and supports ONVIF:

**Step 1:** Enable `ENABLE ONVIF` in the [camera settings](../configuration/camera-settings.md#onvif) and specify the ONVIF port. If the camera requires authentication, also specify its credentials.

**Step 2:** Click the ``Move camera`` button of the camera to display the PTZ controls.

**Step 3:** Two types of controls are available:

- **Continuous**: the camera moves until you click the ``Stop movement`` button.
- **Step by step**: the camera makes a small move each time you click.

Use the ``Speed`` slider to adjust the speed of the movement.
