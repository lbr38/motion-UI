## Logs

### From the web interface

Click the :material-menu: menu icon at the top right of the page, then ``LOGS`` (administrators only). The following logs are available:

| Section | Content |
|---|---|
| `LIVE STREAM` | Logs of go2rtc, the streaming server. Check them if a live stream does not work. |
| `MOTION DETECTION` | Logs of the motion detection service. Check them if motion detection does not start or if nothing is recorded. |
| `SERVICE UNITS` | Status and logs of the background tasks of Motion-UI: autostart, timelapse, camera monitoring, files cleanup, etc. |

Important errors are also displayed at the top of the page to administrators.

### From the host

Startup messages of the container:

```
docker logs motionui
```

Errors of the web interface:

```
docker exec -it motionui tail -f /var/log/nginx/motionui_error.log
```

The logs displayed in the web interface are located in ``/var/lib/docker/volumes/motionui-data/logs/`` on the host.


## Container

| Message | Description |
|---|---|
| `FQDN environment variable must be set` | The container cannot start without the ``FQDN`` environment variable, see [installation](../getting-started/installation.md#prepare-the-environment-variables). |
| `PUID must be greater than or equal to 1000`<br>or<br>`PGID must be greater than or equal to 1000` | The container cannot start with a ``PUID`` or a ``PGID`` lower than 1000. |


## Login

| Message | Description |
|---|---|
| `Too many failed login attempts, please try again in 15 minutes` | There have been 10 failed login attempts for this username in the last 15 minutes. Wait before trying again.<br><br>Failed attempts are counted by username and IP address. Behind a reverse proxy, all the visitors have the IP address of the proxy: the failed attempts of someone else on the same username can block you. |


## Live stream

If the live stream of a camera does not work:

- Check that the URL of the camera is correct, for example by opening it with [VLC](https://www.videolan.org/vlc/).
- Check that the resolution, the frame rate and the credentials are correct in the [camera settings](../configuration/camera-settings.md).
- Try another [stream technology](../configuration/camera-settings.md#stream-technology). MSE is the most compatible one.
- If it only fails with WebRTC from outside your local network, check that the port ``8555`` is open (TCP and UDP), see [External access](../getting-started/external-access.md).
- If it only fails through the reverse proxy, check that its configuration includes the ``Upgrade`` and ``Connection`` headers, see [Reverse proxy](../getting-started/reverseproxy.md).
- For a USB camera, check that the container has access to the device, see [installation](../getting-started/installation.md#pull-and-run-the-docker-image).
- Check the go2rtc logs.


## Motion detection

**Nothing is recorded:**

- Check that motion detection is running: the icon at the top of the page must have a red blinking dot.
- Check that ``MOTION DETECTION`` is enabled in the [camera settings](../configuration/camera-settings.md#motion-detection). A ``Detection`` label is then displayed next to the name of the camera when motion detection is running.
- Decrease the `threshold` [parameter](../configuration/camera-settings.md#motion-parameters).

**Too many events are recorded:** increase the `threshold` or the `minimum_motion_frames` [parameter](../configuration/camera-settings.md#motion-parameters).

**Motion detection starts or stops by itself:** check the [autostart](../usage/autostart.md) configuration.


## Emails

If you do not receive any email:

- Send a test email, see [Send a test email](../usage/alerts.md#send-a-test-email), and check your spam folder.
- Check that an SPF record is configured for your FQDN.
- Motion-UI sends the emails directly to the mail server of the recipient, without using any relay. Check that outgoing connections to the port ``25`` are allowed: many internet providers block it.

Emails that could not be sent stay in the mail queue, with the reason of the failure. To display it:

```
docker exec -it motionui postqueue -p
```


## Report an issue

If you cannot find a solution, open an [issue](https://github.com/lbr38/motion-UI/issues) with the related logs, or ask for help on [Discord](https://discord.gg/Dn8FurvWfX).

!!! warning
    The logs may contain the URL and the credentials of your cameras. Remove them before sharing the logs.
