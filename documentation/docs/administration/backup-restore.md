## What should be backed up

### Application data

Motion-UI application data is stored in a dedicated Docker volume named `motionui-data` which is located in `/var/lib/docker/volumes/motionui-data` on the host (unless you have changed the default location).

This volume contains **databases, logs and configuration files of the application**, as well as the [timelapse](../usage/timelapse.md) pictures.

You should back up this volume to ensure you can restore your data in case of a failure. **This can be done by copying the content of the volume to another location with rsync or cp**. As the database is SQLite, no dump is needed.

!!! warning

    Make sure the container is stopped before backing up the `motionui-data` volume to avoid database writes while the backup is being made. Otherwise you could end up with a corrupted backup and will not be able to restore your data correctly.

    ```bash
    docker stop motionui
    ```

    Motion detection and recording are stopped as well. Start the container again as soon as the backup is done:

    ```bash
    docker start motionui
    ```

### Captures

Motion recordings are stored in a dedicated Docker volume named `motionui-captures` which is located in `/var/lib/docker/volumes/motionui-captures` on the host (unless you have changed the default location).

This volume contains the recorded videos and images of the cameras.

You should back up this volume to ensure you can restore your data in case of a failure. **This can be done by copying the content of the volume to another location with rsync or cp**.

### Summary

In summary, you should back up the `motionui-data` and `motionui-captures` volume directories which are located:

| Volume name | Content | Default location on host |
|-------------|---------|------------------|
| `motionui-data` | Databases, logs, configuration and timelapse pictures | `/var/lib/docker/volumes/motionui-data` |
| `motionui-captures` | Recorded videos and images | `/var/lib/docker/volumes/motionui-captures` |


## Restoring from backup

First stop the container:

```bash
docker stop motionui
```

Restore the backup by copying the content of your backup to the volumes:

```bash
rsync -aP --delete my_backup/motionui-data/ /var/lib/docker/volumes/motionui-data/
rsync -aP --delete my_backup/motionui-captures/ /var/lib/docker/volumes/motionui-captures/
```

Make sure the permissions are correct (replace ``33`` with your ``PUID`` if you have set one):

```bash
chown -R 33 /var/lib/docker/volumes/motionui-data
chown -R 33 /var/lib/docker/volumes/motionui-captures
```

### Same version

If the backup was made with the version you are running, start the container:

```bash
docker start motionui
```

### Previous version

If you are restoring a previous version of the application, delete the current container and image, then run the image of the version you are restoring:

```bash
docker rm -f motionui
docker image rm lbr38/motionui:<CURRENT_VERSION>

# Set your own FQDN and the version of the image you want to use
docker run -d --restart unless-stopped --name motionui --network=host \
    -e FQDN=motionui.example.com \
    -v /etc/localtime:/etc/localtime:ro \
    -v /var/lib/docker/volumes/motionui-data:/var/lib/motionui \
    -v /var/lib/docker/volumes/motionui-captures:/var/lib/motion \
    lbr38/motionui:<VERSION>
```

If you are using USB cameras, do not forget the `--device` option (see [installation](../getting-started/installation.md#pull-and-run-the-docker-image)).
