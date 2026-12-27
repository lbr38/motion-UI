## Update Motion-UI

!!! warning "Upgrade path"
    To avoid any issues, you must avoid skipping versions when updating Motion-UI.

    For example, if you are currently running version ``6.0.0``, you must update to ``6.0.1`` then ``6.1.0``, etc, until you reach the latest version.

    This is to ensure that all database migrations are applied correctly. See the [releases page](https://github.com/lbr38/motion-UI/releases) for all available versions.

When a new version of Motion-UI is released, administrators are notified in the web interface: click the :material-menu: menu icon at the top right of the page, then ``NOTIFICATIONS``, to see all the versions to go through.

You can update your installation by following these steps:

Stop and delete the current container:

```
docker stop motionui
docker rm -f motionui
```

Delete the current image (specify the version you were running, or ``latest``):

```
docker image rm lbr38/motionui:<CURRENT_VERSION>
```

Pull and run the new Docker image (specify the **target version** or ``latest`` if you were on the latest version before). You will need to pass the following environment variables to the container:

- ``FQDN`` - Fully Qualified Domain Name of the Motion-UI server.

??? "Additional environment variables"

    - ``PUID`` - (Optional) UID for the main user inside the container (default 33, must be greater than or equal to 1000 if set). This can be useful to avoid permission issues between the host and the container when using persistent volumes.

    - ``PGID`` - (Optional) GID for the main group inside the container (default 33, must be greater than or equal to 1000 if set). This can be useful to avoid permission issues between the host and the container when using persistent volumes.

If you are using USB cameras, do not forget the ``--device`` option (see [installation](../getting-started/installation.md#pull-and-run-the-docker-image)).

```bash
docker run -d --restart unless-stopped --name motionui --network=host \
    -e FQDN=motionui.example.com \
    -v /etc/localtime:/etc/localtime:ro \
    -v /var/lib/docker/volumes/motionui-data:/var/lib/motionui \
    -v /var/lib/docker/volumes/motionui-captures:/var/lib/motion \
    lbr38/motionui:<VERSION>
```
