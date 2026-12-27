## Access the go2rtc web interface

Motion-UI uses [go2rtc](https://github.com/AlexxIT/go2rtc) to stream the cameras. Its web interface can be useful to debug a stream. You need to be logged in to Motion-UI as an administrator to access it.

!!! warning
    The go2rtc web interface gives full control over the streaming server. Do not edit the streams from there, as they are managed by Motion-UI.

**Step 1:** Retrieve the password. It is generated the first time Motion-UI is started and is only displayed in the logs of the container:

```bash
docker logs motionui 2>&1 | grep -A 2 "Generated password for /go2rtc"
```

**Step 2:** Log in to Motion-UI as an administrator.

**Step 3:** Go to ``https://<FQDN>/go2rtc/`` and log in with the ``go2rtc`` username and the password.

If you have lost the password (the logs are deleted with the container when updating Motion-UI), delete the password file and restart the container to generate a new one:

```bash
rm /var/lib/docker/volumes/motionui-data/go2rtc/.htpasswd
docker restart motionui
```
