Each camera has its own settings. To open them, from the **Cameras and stream** page, click the :material-cog: ``Camera settings`` button of the camera. Click the ``Save`` button at the bottom of the panel to apply your changes.

Only administrators can access the camera settings.


## Main stream

| Parameter | Description |
|---|---|
| `NAME` | Name of the camera. |
| `CAMERA MAIN STREAM` | Device path (e.g. `/dev/video0`) or stream URL (e.g. `rtsp://...` or `http://...`) of the camera. |
| `RESOLUTION` | Must match the resolution of the camera. |
| `FRAME RATE` | Must match the frame rate of the camera. Default: 25. |
| `ROTATE` | Rotate the image by 90, 180 or 270 degrees. Set to 0 to disable rotation.<br>Note: rotating the image is a CPU intensive operation. |
| `TEXT LEFT` / `TEXT RIGHT` | Text to display on the left or right side of the image. |
| `TIMESTAMP LEFT` / `TIMESTAMP RIGHT` | Display the date and time on the left or right side of the image. |


## Secondary stream

Many network cameras provide a second stream with a lower resolution. If your camera does, it is recommended to add it here: the secondary stream is used to **detect** motion, which reduces CPU usage, while the main stream is still used to **record** the events.

| Parameter | Description |
|---|---|
| `CAMERA SECONDARY STREAM` | URL of the secondary stream (e.g. `rtsp://...` or `http://...`). Leave empty if the camera only has one stream. |
| `SECONDARY STREAM RESOLUTION` | Must match the resolution of the secondary stream. |
| `SECONDARY STREAM FRAME RATE` | Must match the frame rate of the secondary stream. Default: 25. |


## Authentication

| Parameter | Description |
|---|---|
| `AUTHENTICATION` | Enable it if the camera requires a username and a password to access its video stream or its ONVIF service. |

!!! warning
    The credentials are stored in **clear text** in the Motion-UI database.


## ONVIF

| Parameter | Description |
|---|---|
| `ENABLE ONVIF` | Enable it if the camera supports the ONVIF protocol, to move the camera with the PTZ controls (see [Move a camera](../usage/live.md#move-a-camera-ptz)). |
| `ONVIF PORT` | Port number of the ONVIF service. Default: 80. |


## Motion detection

| Parameter | Description |
|---|---|
| `MOTION DETECTION` | Enable or disable motion detection for this camera. |
| `CONFIGURE MOTION DETECTION` | Edit the raw motion parameters of this camera, see below. |
| `EVENTS MEDIAS RETENTION` | Number of days to keep the pictures and videos of the events. Older files are deleted every day at midnight. Default: 30. |

!!! info
    Enabling motion detection on a camera is not enough to detect motion: the motion detection service must also be running. Start it from the **Motion detection** page, or let [autostart](../usage/autostart.md) do it.

### Motion parameters

Click the ``Configure`` button to edit the raw parameters of [motion](https://github.com/Motion-Project/motion) for this camera. Use the search field to find a parameter.

Each parameter can be:

- **Enabled or disabled** with its switch. Motion uses its own default value for a disabled parameter.
- **Locked** with the :material-lock-open-variant: icon. Some parameters (resolution, frame rate, stream URL, text...) are overwritten each time the camera settings are saved. Lock a parameter to keep your own value.

The :material-open-in-new: icon opens the official Motion documentation of the parameter. If the motion detection service is running, it is restarted when you save the parameters.

These are the parameters you are most likely to adjust. The default values are the ones set by Motion-UI when a camera is added:

| Parameter | Default | Description |
|---|---|---|
| `threshold` | 1500 | Minimum number of changed pixels that triggers an event. Increase it if you have too many false detections, decrease it if some motions are missed. |
| `minimum_motion_frames` | 1 | Number of frames that must contain motion to trigger an event. Increase it to ignore very short motions. |
| `event_gap` | 30 | Number of seconds without motion that ends an event. |
| `pre_capture` | 1 | Number of frames to record before the motion. |
| `post_capture` | 5 | Number of frames to record after the motion. |
| `movie_max_time` | 15 | Maximum length of a video, in seconds. A longer event is split into several videos. |


## Stream technology

The `STREAM TECHNOLOGY` parameter defines how the live stream is sent to your browser:

| Technology | Description |
|---|---|
| `MSE` | Default. Works without any additional configuration. |
| `WebRTC` | More efficient, with less latency, but may not work in some cases. From outside your local network, it requires the port ``8555`` to be open (see [External access](../getting-started/external-access.md)). |
| `MJPEG` | To be used with ``http://`` cameras. Sound is not supported. |


## Timelapse

See [Timelapse](../usage/timelapse.md).


## Monitoring

Motion-UI can check every minute that the camera is reachable, and send an email if it is not.

| Parameter | Description |
|---|---|
| `ENABLE MONITORING` | Enable or disable the monitoring of the camera. |
| `RECIPIENTS` | Email addresses to send the alerts to. You can select the email addresses of the Motion-UI users or type other ones. No email is sent as long as there is no recipient. |

The main stream and the secondary stream (if any) are both checked. Only one email is sent when the camera goes offline, not one every minute.

To be able to send emails, see the [requirements](../getting-started/requirements.md#software-and-configuration).


## Skaping webcams

[Skaping](https://www.skaping.com) webcams can be added as cameras: use the URL of the webcam page (e.g. ``https://www.skaping.com/grenoble/bastille``) as `CAMERA MAIN STREAM`.

These webcams have no video stream, they publish a picture from time to time. Motion-UI checks every minute if a new picture is available and displays the latest one, with the date it was taken. As there is no video stream, motion detection, sound, rotation and PTZ controls are not available, but the pictures can be used to create a [timelapse](../usage/timelapse.md).
