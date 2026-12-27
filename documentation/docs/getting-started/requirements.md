## Hardware

- :material-cpu-64-bit: CPU and RAM can be heavily used when motion detection is running, depending on the number of cameras and the resolution of the stream
- :material-harddisk: Disk space depends on the number of cameras and the number of days you want to keep images and videos

## Software and configuration

- :simple-docker: Docker (service must be up and running)
- :material-certificate: If you want to access the web interface through a secure connection (``https://``), you will need a reverse proxy (nginx for example), a fully qualified domain name (FQDN) and a valid SSL certificate for this FQDN
- :material-email-fast-outline: At least an SPF record configured for your FQDN, to be able to send emails from Motion-UI
