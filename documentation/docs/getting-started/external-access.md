If you want to access Motion-UI from outside your local network, you have two options:

## Option 1: through a VPN (recommended)

Set up a VPN connection to your local network and access Motion-UI through the VPN.

## Option 2: router port forwarding

!!! warning
    Make sure you know what you are doing and that you are aware of the security risks associated with exposing services to the internet. Firewall rules are mandatory to secure your setup.

- Add a DNS record for your FQDN pointing to your public IP address.
- Configure your router to forward the following ports to the host where the Motion-UI container is running:

    | Port | Protocol | Usage |
    |---|---|---|
    | ``443`` | TCP | Web interface (through the [reverse proxy](reverseproxy.md)), MSE and MJPEG live streams |
    | ``8555`` | TCP and UDP | WebRTC live streams. Not needed if none of your cameras uses the WebRTC stream technology |

- Set up firewall rules on your router, on your host or both, to only allow access to these ports from trusted IP addresses.
