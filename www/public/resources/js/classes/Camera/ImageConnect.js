/**
 * Displays a remote image camera: its latest picture, downloaded by the server when the webcam publishes a new one
 */
class ImageConnect
{
    constructor(id)
    {
        // Camera ID
        this.id = id;

        // Date of the displayed picture (HTTP date)
        this.date = null;

        // The <img> element that displays the picture
        this.imageElement = null;

        // Periodic refresh
        this.refreshInterval = null;
    }

    /**
     * Display the picture, then check every minute if there is a new one
     */
    connect()
    {
        this.refreshInterval = setInterval(() => this.refresh(), 60000);
        this.refresh();
    }

    /**
     * Get the latest picture and display it if it has changed
     */
    async refresh()
    {
        try {
            // The picture is only downloaded if it has changed, otherwise the browser uses the one in its cache
            const response = await fetch('/remote-image/camera-' + this.id + '/latest.jpg', { cache: 'no-cache' });

            if (!response.ok) {
                throw new Error('HTTP ' + response.status);
            }

            // Modification date of the file: date the picture was taken
            const date = response.headers.get('Last-Modified');

            if (this.imageElement && date === this.date) {
                return;
            }

            const picture = await response.blob();

            // The camera has been disconnected in the meantime
            if (!this.refreshInterval) {
                return;
            }

            this.display(picture, date);
        } catch (error) {
            console.error('Could not get the latest picture of camera ' + this.id + ':', error);

            // Keep the previous picture, if any
            if (this.refreshInterval && !this.imageElement) {
                Camera.showStreamError(this.id, __('No picture available'));
            }
        }
    }

    /**
     * Display a picture and its date
     * @param {Blob} picture
     * @param {string} date
     */
    display(picture, date)
    {
        const formattedDate = moment(new Date(date)).format('YYYY-MM-DD HH:mm');

        if (this.imageElement) {
            URL.revokeObjectURL(this.imageElement.src);
        } else {
            // Replace the <video> element
            this.imageElement = document.createElement('img');
            $('.video-container[camera-id="' + this.id + '"]').empty().append(this.imageElement);
        }

        this.imageElement.src = URL.createObjectURL(picture);
        this.date = date;

        this.showDate(formattedDate);

        Camera.hideStreamError(this.id);
        Camera.hideStreamLoading(this.id);
        Camera.showStream(this.id);
    }

    /**
     * Display the date of the picture under the camera and on the picture (if enabled), an empty date removes it
     * @param {string} date
     */
    showDate(date)
    {
        $('.camera-picture-date[camera-id="' + this.id + '"]').text(date ? ' ● ' + date : '');
        $('.camera-image[camera-id="' + this.id + '"] p.camera-image-timestamp').text(date);
    }

    /**
     * Stop refreshing the picture and remove it
     */
    disconnect()
    {
        clearInterval(this.refreshInterval);
        this.refreshInterval = null;

        if (this.imageElement) {
            URL.revokeObjectURL(this.imageElement.src);
            this.imageElement.remove();
            this.imageElement = null;
            this.showDate('');
        }
    }
}
