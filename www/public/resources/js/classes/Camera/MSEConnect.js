class MSEConnect
{
    constructor(id, streamTechnology, cameraWidth)
    {
        // Camera ID
        this.id = id;

        // Stream technology: 'mse' or 'mjpeg'
        this.streamTechnology = streamTechnology;

        // Width of the camera video element
        this.cameraWidth = cameraWidth;

        // Retry counter for connection attempts
        this.retry = 0;

        // Pending reconnection timeout
        this.reconnectTimeout = null;

        // The video element that will display the stream
        this.videoElement = null;

        // Store event listener references to allow removal later
        this.eventListeners = {
            onError: null,
            onWsError: null,
            onWsClose: null,
            onStreamReady: null,
            onStreamError: null
        };
    }

    /**
     * Connect to a camera via MSE or MJPEG stream
     * @returns 
     */
    async connect()
    {
        // Save reference to 'this' camera instance, to use in event listeners
        const self = this;

        // Remove the <video-stream> element of a previous connection attempt, if any. Otherwise the new element
        // would be created inside it (its inner <video> has the camera-id attribute) and the old one would keep
        // reconnecting on its own
        if (this.videoElement) {
            this.cleanupEventListeners();
            // Close its WebSocket now, instead of after the player's 5 seconds grace period on removal
            if (this.videoElement.video) {
                this.videoElement.ondisconnect();
            }
            this.videoElement.remove();
            this.videoElement = null;
        }

        // Create <video> element for the stream, if not exist
        Camera.createVideoStreamElement(self.id);

        // videoElement must be the <video> with the camera-id attribute
        const video = document.querySelector('video[camera-id="' + self.id + '"]');

        /** @type {VideoStream} */
        this.videoElement = document.createElement('video-stream');
        this.videoElement.mode = this.streamTechnology;
        this.videoElement.style.flex = '1 0 ' + this.cameraWidth;
        this.videoElement.src = new URL('api/ws?src=camera_' + self.id, location.href);
        this.videoElement.cameraId = self.id;

        // When video is loaded, hide the loading div, replace existing video with this.videoElement
        video.replaceWith(this.videoElement);

        // Define event functions and store them for later removal

        // On video error
        this.eventListeners.onError = function(event) {
            console.error('Video stream error for camera ' + self.id + ':', event);
            Camera.showStreamError(self.id, __('Stream connection failed'));
        };

        // On WebSocket error
        this.eventListeners.onWsError = function(event) {
            console.error('WebSocket error for camera ' + self.id + ':', event.detail);
            Camera.showStreamError(self.id, event.detail.message || __('Connection error'), true);

            // showStreamError() removes the <video-stream> element, which closes its WebSocket without emitting
            // 'ws-close': retry from here, after leaving the error displayed for a few seconds
            self.reconnect(5000);
        };

        // On WebSocket close
        this.eventListeners.onWsClose = function(event) {
            console.warn('WebSocket closed for camera ' + self.id + ':', event.detail);
            self.reconnect();
        };

        // On stream ready
        this.eventListeners.onStreamReady = function(event) {
            console.log('Stream ready for camera ' + self.id);
            Camera.hideStreamError(self.id);
            Camera.hideStreamLoading(self.id);
            Camera.showStream(self.id);

            // Reset retry counter
            self.retry = 0;
        };

        // On stream error
        this.eventListeners.onStreamError = function(event) {
            Camera.showStreamError(self.id, event.detail.message);
        };

        // Add event listeners
        this.videoElement.addEventListener('error', this.eventListeners.onError);
        this.videoElement.addEventListener('ws-error', this.eventListeners.onWsError);
        this.videoElement.addEventListener('ws-close', this.eventListeners.onWsClose);
        this.videoElement.addEventListener('stream-ready', this.eventListeners.onStreamReady);
        this.videoElement.addEventListener('stream-error', this.eventListeners.onStreamError);
    }

    /**
     * Try to reconnect, up to 3 times
     * @param {int} delay Delay (ms) before starting the reconnection
     */
    reconnect(delay = 0)
    {
        // A reconnection is already pending
        if (this.reconnectTimeout) {
            return;
        }

        this.reconnectTimeout = setTimeout(() => {
            if (this.retry >= 3) {
                this.reconnectTimeout = null;
                console.error('Max retry attempts reached for camera ' + this.id + ' (' + this.retry + '). Giving up.');
                Camera.showStreamError(this.id, __('Max reconnection attempts reached'));
                return;
            }

            this.retry++;

            Camera.hideStream(this.id);
            Camera.hideStreamError(this.id);
            Camera.showStreamLoading(this.id, sprintf(__('Reconnecting (%d of %d)...'), this.retry, 3));

            this.reconnectTimeout = setTimeout(() => {
                this.reconnectTimeout = null;
                this.connect();
            }, 1000);
        }, delay);
    }

    /**
     * Cancel a pending reconnection
     */
    cancelReconnect()
    {
        clearTimeout(this.reconnectTimeout);
        this.reconnectTimeout = null;
    }

    /**
     * Delete a specific event listener
     * @param {string} eventType
     */
    removeEventListener(eventType) {
        if (!this.videoElement || !this.eventListeners) return;

        const eventMap = {
            'error': 'onError',
            'ws-error': 'onWsError', 
            'ws-close': 'onWsClose',
            'stream-ready': 'onStreamReady',
            'stream-error': 'onStreamError'
        };

        const listenerKey = eventMap[eventType];
        if (listenerKey && this.eventListeners[listenerKey]) {
            this.videoElement.removeEventListener(eventType, this.eventListeners[listenerKey]);
            this.eventListeners[listenerKey] = null;
            console.log(`Event listener '${eventType}' removed for camera ${this.id}`);
        }
    }

    /**
     * Cleans up all event listeners from the video stream
     */
    cleanupEventListeners() {
        if (this.videoElement && this.eventListeners) {
            if (this.eventListeners.onError) {
                this.videoElement.removeEventListener('error', this.eventListeners.onError);
            }
            if (this.eventListeners.onWsError) {
                this.videoElement.removeEventListener('ws-error', this.eventListeners.onWsError);
            }
            if (this.eventListeners.onWsClose) {
                this.videoElement.removeEventListener('ws-close', this.eventListeners.onWsClose);
            }
            if (this.eventListeners.onStreamReady) {
                this.videoElement.removeEventListener('stream-ready', this.eventListeners.onStreamReady);
            }
            if (this.eventListeners.onStreamError) {
                this.videoElement.removeEventListener('stream-error', this.eventListeners.onStreamError);
            }

            // Reset references
            this.eventListeners = {
                onError: null,
                onWsError: null,
                onWsClose: null,
                onStreamReady: null,
                onStreamError: null
            };

            console.log('All event listeners cleaned up for camera ' + this.id);
        }
    }
}
