Motion-UI can take a picture of a camera at regular intervals and play the pictures of a day as a video.

Timelapse does not depend on motion detection: pictures are taken even if motion detection is stopped.

## Enable timelapse

From the **Cameras and stream** page:

**Step 1:** Click the :material-cog: ``Camera settings`` button of the camera.

**Step 2:** Turn on the ``ENABLE TIMELAPSE`` switch and configure the timelapse:

| Parameter | Description |
|---|---|
| `INTERVAL` | Interval between two pictures, from 5 seconds to 1 hour. Default: 5 minutes. |
| `IMAGES RETENTION` | Number of days to keep the pictures. Older pictures are deleted every day at midnight. Default: 30. |
| `CAPTURE PERIOD` | Take pictures `All day`, or only during a `Time slot` (e.g. to avoid dark pictures at night). If the end time is earlier than the start time, the capture continues until the next day. |

**Step 3:** Click the ``Save`` button.

!!! info "Disk space"
    The shorter the interval, the more disk space is used: an interval of 5 seconds generates more than 17,000 pictures per day. The pictures are stored in the ``motionui-data`` volume.


## Watch a timelapse

From the **Cameras and stream** page:

**Step 1:** Click the :material-image-multiple: ``Camera timelapse`` button in the [camera controls](live.md#camera-controls).

**Step 2:** Select the day to watch.

**Step 3:** Click the play button. Use the slider to go to a specific time, and the list to change the speed (from 2 to 40 images per second).

!!! info
    A picture identical to the previous one is not saved. This is why there can be fewer pictures than expected for [Skaping webcams](../configuration/camera-settings.md#skaping-webcams), which only publish a picture from time to time.
