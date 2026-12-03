class WebRTCConnect
{
    constructor()
    {
        this.cameraConnection = {
            connected: false,
            retries: 0
        };
        this.videoTimeout = null;
        this.statsInterval = null;
        this.lastFrameCount = 0;

        // Pending reconnection after a connection loss
        this.connectionLostTimeout = null;
    }

    /**
     * Connect to a camera via WebRTC
     * Connection is monitored to ensure frames are being received
     * @param {*} cameraId 
     * @returns 
     */
    async connect(cameraId)
    {
        const video = document.querySelector('video[camera-id="' + cameraId + '"]');
        
        if (!video) {
            Camera.showStreamError(cameraId, sprintf(__('Camera #%s video element not found'), cameraId));
            return;
        }

        // Close existing connection
        this.closeConnection();

        // Open connection to the camera
        this.connection = await connect(cameraId);

        // Reconnect as soon as the connection is lost, without waiting for the stats monitoring
        this.watchConnection(cameraId, this.connection);

        // Start monitoring WebRTC stats
        this.startStatsMonitoring(cameraId);
    }

    /**
     * Watch the peer connection state and the signaling WebSocket, to reconnect when the connection is lost.
     * Events of a previous connection (replaced or closed) are ignored.
     * @param {*} cameraId
     * @param {object} connection Connection returned by connect() (see js/stream/webrtc.js)
     */
    watchConnection(cameraId, connection)
    {
        const pc = connection.peerConnection;

        pc.addEventListener('connectionstatechange', () => {
            if (this.connection !== connection) {
                return;
            }

            switch (pc.connectionState) {
                // The connection recovered by itself: cancel the pending reconnection
                case 'connected':
                    this.clearConnectionLostTimeout();
                    break;

                // Can be transient (some packets lost), the connection may recover by itself: give it some time
                case 'disconnected':
                    this.onConnectionLost(cameraId, connection, 'connection disconnected', 5000);
                    break;

                // Final state, the connection will not recover
                case 'failed':
                    this.onConnectionLost(cameraId, connection, 'connection failed', 0);
                    break;
            }
        });

        // webrtc.js closes the peer connection when the WebSocket is closed (go2rtc restarted or unreachable, go2rtc
        // error message...), without any 'connectionstatechange' event. Wait a bit before reconnecting, to give time
        // to go2rtc to restart
        connection.websocket.addEventListener('close', () => {
            if (this.connection !== connection) {
                return;
            }

            this.onConnectionLost(cameraId, connection, 'websocket closed', 5000);
        });
    }

    /**
     * Reconnect after a connection loss, if the connection did not recover meanwhile
     * @param {*} cameraId
     * @param {object} connection Connection that was lost
     * @param {string} reason For the logs
     * @param {int} delay Delay (ms) before reconnecting
     */
    onConnectionLost(cameraId, connection, reason, delay)
    {
        // A reconnection is already pending
        if (this.connectionLostTimeout) {
            return;
        }

        console.warn('Camera #' + cameraId + ': WebRTC ' + reason + ', reconnecting in ' + (delay / 1000) + 's if not recovered');

        this.connectionLostTimeout = setTimeout(() => {
            this.connectionLostTimeout = null;

            // The connection has been replaced or closed meanwhile
            if (this.connection !== connection) {
                return;
            }

            // The connection recovered meanwhile
            if (connection.peerConnection.connectionState === 'connected' && connection.websocket.readyState === WebSocket.OPEN) {
                console.info('Camera #' + cameraId + ': WebRTC connection recovered');
                return;
            }

            // If video has been disabled by the user then close the connection
            if (Camera.isDisabled(cameraId)) {
                this.closeConnection();
                return;
            }

            this.reconnect(cameraId, __('Reconnecting (%d of %d)...'), __('Max reconnection attempts reached'));
        }, delay);
    }

    /**
     * Clear a pending reconnection after a connection loss
     */
    clearConnectionLostTimeout()
    {
        if (this.connectionLostTimeout) {
            clearTimeout(this.connectionLostTimeout);
            this.connectionLostTimeout = null;
        }
    }

    /**
     * Start monitoring WebRTC stats to ensure frames are being received
     * @param {*} cameraId 
     * @returns 
     */
    startStatsMonitoring(cameraId)
    {
        if (!this.connection || !this.connection.peerConnection) {
            console.error('No peer connection available for stats monitoring');
            return;
        }

        // Stop existing stats monitoring
        if (this.statsInterval) {
            clearInterval(this.statsInterval);
        }

        let consecutiveFailures = 0;
        const maxFailures = 3;

        // Check every 2 seconds the stats
        this.statsInterval = setInterval(async () => {
            // If video has been disabled by the user then close the connection
            if (Camera.isDisabled(cameraId)) {
                this.closeConnection();
                return;
            }

            try {
                const stats = await this.connection.peerConnection.getStats();
                let currentFrameCount = 0;

                // Look for video inbound RTP stats
                stats.forEach(report => {
                    if (report.type === 'inbound-rtp' && report.mediaType === 'video') {
                        currentFrameCount = report.framesReceived || 0;
                    }
                });

                // Check if new frames are being received
                if (currentFrameCount > this.lastFrameCount) {
                    // New frames detected
                    this.onFramesReceived(cameraId);
                    this.lastFrameCount = currentFrameCount;
                    consecutiveFailures = 0;
                } else {
                    // No new frames
                    consecutiveFailures++;
                    console.warn(`Camera #${cameraId}: No new frames (${consecutiveFailures}/${maxFailures})`);
                    
                    if (consecutiveFailures >= maxFailures) {
                        this.onNoFramesReceived(cameraId);
                    }
                }
            } catch (error) {
                console.error('Error getting WebRTC stats:', error);
                consecutiveFailures++;
                
                if (consecutiveFailures >= maxFailures) {
                    this.onNoFramesReceived(cameraId);
                }
            }
        }, 5000);
    }

    /**
     * Handle frames received successfully
     * @param {*} cameraId 
     */
    onFramesReceived(cameraId)
    {
        // Frames received successfully
        this.cameraConnection.connected = true;
        this.cameraConnection.retries = 0; // Reset retries on success

        Camera.hideStreamError(cameraId);
        Camera.hideStreamLoading(cameraId);
        Camera.showStream(cameraId);
        
        // Reset timeout
        this.clearVideoTimeout();
    }

    /**
     * Handle no frames received
     * @param {*} cameraId 
     * @returns 
     */
    onNoFramesReceived(cameraId)
    {
        console.warn('Camera #' + cameraId + ' no frames received');

        this.reconnect(cameraId, __('Error: no frames received, trying to reconnect (%d of %d)...'), __('No frames received'));
    }

    /**
     * Reconnect, up to 3 attempts (the counter is reset when frames are received)
     * @param {*} cameraId
     * @param {string} retryMessage Message displayed while reconnecting (with the attempt and max attempts)
     * @param {string} errorMessage Message displayed when the attempts are exhausted
     */
    reconnect(cameraId, retryMessage, errorMessage)
    {
        // If we have less than 3 attempts, reconnect
        if (this.cameraConnection.retries < 3) {
            this.cameraConnection.retries++;
            console.info('Camera #' + cameraId + ' reconnecting... (attempt ' + this.cameraConnection.retries + ')');

            Camera.hideStream(cameraId);
            Camera.hideStreamError(cameraId);
            Camera.showStreamLoading(cameraId, sprintf(retryMessage, this.cameraConnection.retries, 3));

            // Reconnect
            this.connect(cameraId);
            return;
        }

        // If we exhausted the attempts
        Camera.hideStreamLoading(cameraId);
        Camera.showStreamError(cameraId, errorMessage);

        this.closeConnection();
    }

    /**
     * Close the WebRTC connection and stop monitoring
     */
    closeConnection()
    {
        // Stop stats monitoring
        if (this.statsInterval) {
            clearInterval(this.statsInterval);
            this.statsInterval = null;
        }

        // Close the WebRTC connection
        if (this.connection) {
            console.info('Closing WebRTC connection');
            this.connection.close();
            this.connection = null;
        }
        
        this.cameraConnection.connected = false;
        this.lastFrameCount = 0;
        this.clearVideoTimeout();
        this.clearConnectionLostTimeout();
    }

    /**
     * Clear any existing video timeout
     */
    clearVideoTimeout()
    {
        if (this.videoTimeout) {
            clearTimeout(this.videoTimeout);
            this.videoTimeout = null;
        }
    }
}
