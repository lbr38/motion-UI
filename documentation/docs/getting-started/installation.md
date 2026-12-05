## Prepare the environment variables

You will need to pass the following environment variables to the container:

- ``FQDN`` - Fully Qualified Domain Name of the Motion-UI server.

??? "Additional environment variables"

    - ``PUID`` - (Optional) UID for the main user inside the container (default 33, must be greater than or equal to 1000 if set). This can be useful to avoid permission issues between the host and the container when using persistent volumes.

    - ``PGID`` - (Optional) GID for the main group inside the container (default 33, must be greater than or equal to 1000 if set). This can be useful to avoid permission issues between the host and the container when using persistent volumes.

## Pull and run the Docker image

Once everything is ready, pull and run the Docker image with the environment variables and the persistent volumes:

```bash
docker run -d --restart unless-stopped --name motionui --network=host \
    -e FQDN=motionui.example.com \
    -v /etc/localtime:/etc/localtime:ro \
    -v /var/lib/docker/volumes/motionui-data:/var/lib/motionui \
    -v /var/lib/docker/volumes/motionui-captures:/var/lib/motion \
    lbr38/motionui:latest
```

!!! info "USB cameras"
    To use a camera connected to the host (e.g. ``/dev/video0``), give the container access to the device by adding the ``--device`` option to the ``docker run`` command (one option per camera):

    ```bash
    --device=/dev/video0:/dev/video0
    ```

Two persistent volumes will be created on your local host:

- ``motionui-data`` (default path: ``/var/lib/docker/volumes/motionui-data/``): contains database and log files
- ``motionui-captures`` (default path: ``/var/lib/docker/volumes/motionui-captures/``): contains event media files recorded by motion, this directory might grow large depending on your usage

## Check that the container is running

```
docker ps
```

```
CONTAINER ID   IMAGE                   COMMAND       CREATED       STATUS          PORTS     NAMES
18a274c32a8c   lbr38/motionui:latest   "/init"       12 days ago   Up 11 minutes             motionui
```

## First login

Once the container is up and running, Motion-UI will be accessible through a web browser on [http://localhost:8080](http://localhost:8080).

It is recommended to configure a reverse proxy to access the web interface through a dedicated FQDN on port ``443`` (you will need a valid SSL certificate). See [this section](reverseproxy.md) for an example of nginx reverse proxy configuration.

Default credentials to access the web interface:

- **Username:** admin
- **Password:** motionui

Change this password after the first login, see [Users](../configuration/users.md#personal-information-and-password).
