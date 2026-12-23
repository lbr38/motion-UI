/**
 *  Timelapse player of a camera
 */
class Timelapse
{
    constructor()
    {
        // Pictures of the timelapse being viewed (file names), their directory and the index of the printed one
        this.pictures = [];
        this.path = '';
        this.index = 0;

        // Pictures being loaded or already loaded, by index, and number of pictures to load in advance when playing
        this.images = new Map();
        this.preloadCount = 20;

        // Pictures per second, null until the user selects another speed than the default one
        this.speed = null;

        // Current playback, null if paused, and whether it is suspended while the user moves the slider
        this.playback = null;
        this.suspended = false;

        // Current loading of the picture selected by the user, null if none
        this.seeking = null;

        // The back button (e.g. on a phone) closes the timelapse instead of leaving the page, see open()
        window.addEventListener('popstate', () => this.remove());
    }

    /**
     *  Return true if the timelapse is opened
     */
    isOpened()
    {
        return $('#timelapse').length > 0;
    }

    /**
     *  Open the timelapse of the specified camera
     *  @param {string} cameraId
     */
    open(cameraId)
    {
        ajaxRequest(
            // Controller:
            'timelapse',
            // Action:
            'get-timelapse',
            // Data:
            {
                cameraId: cameraId
            },
            // Print success alert:
            false,
            // Print error alert:
            true
        ).then(() => {
            // The button may have been clicked twice
            if (this.isOpened()) {
                return;
            }

            $('body').append('<div id="timelapse" tabindex="-1"></div>');

            this.print(jsonValue.message);

            // The page behind no longer has the focus
            $('#timelapse').trigger('focus');

            history.pushState({ timelapse: true }, '');
        });
    }

    /**
     *  Close the timelapse
     */
    close()
    {
        if (!this.isOpened()) {
            return;
        }

        this.remove();

        // Leave the history entry added when opening the timelapse
        history.back();
    }

    /**
     *  Remove the timelapse from the page
     */
    remove()
    {
        this.reset();

        $('#timelapse').remove();
    }

    /**
     *  Stop everything in progress and forget the loaded pictures
     */
    reset()
    {
        this.pause();
        this.seeking = null;
        this.preload(0, 0);
    }

    /**
     *  Print the timelapse of another date
     *  @param {string} date
     */
    changeDate(date)
    {
        const picture = $('#timelapse .timelapse-picture');

        // Date cleared by the user: print the current one again
        if (date == '') {
            $('#timelapse-date-input').val(picture.attr('date'));
            return;
        }

        this.pause();

        ajaxRequest(
            // Controller:
            'timelapse',
            // Action:
            'get-timelapse-by-date',
            // Data:
            {
                cameraId: picture.attr('camera-id'),
                date: date
            },
            // Print success alert:
            false,
            // Print error alert:
            true
        ).then(() => {
            // The timelapse may have been closed in the meantime
            if (this.isOpened()) {
                this.print(jsonValue.message);
            }
        });
    }

    /**
     *  Print the content of the timelapse. Its container is kept, otherwise the browser would leave the full screen
     *  @param {string} content
     */
    print(content)
    {
        // Forget the pictures of the previous date
        this.reset();

        $('#timelapse').html(content);

        const picture = $('#timelapse .timelapse-picture');

        this.pictures = JSON.parse(picture.attr('pictures'));
        this.path = '/timelapse/camera-' + picture.attr('camera-id') + '/' + picture.attr('date') + '/';

        // Not supported by all the browsers (e.g. iPhone), the timelapse already fills the page
        $('.timelapse-fullscreen-btn').toggle(document.fullscreenEnabled === true);

        // No pictures for this date: there is nothing to play
        if (this.pictures.length == 0) {
            return;
        }

        // Keep the speed selected by the user
        if (this.speed !== null) {
            $('#timelapse-speed-input').val(this.speed);
        }

        $('.timelapse-first-time').text(this.getTime(0));
        $('.timelapse-last-time').text(this.getTime(this.pictures.length - 1));

        this.seek(parseInt(picture.attr('index')));
    }

    /**
     *  Return the time of a picture, from its name (e.g. timelapse_08-17-50.avif)
     *  @param {number} index
     */
    getTime(index)
    {
        return this.pictures[index].split('_')[1].split('.')[0].replaceAll('-', ':');
    }

    /**
     *  Load and decode a picture, for it to be printed at once
     *  Resolved with null if it cannot be displayed (e.g. missing or empty file)
     *  @param {number} index
     */
    load(index)
    {
        if (!this.images.has(index)) {
            const image = new Image();

            image.decoding = 'sync';
            image.src = this.path + this.pictures[index];

            this.images.set(index, {
                image: image,
                loaded: image.decode().then(() => image, () => null)
            });
        }

        return this.images.get(index).loaded;
    }

    /**
     *  Load the specified pictures, and forget all the other ones
     *  @param {number} first   Index of the first picture
     *  @param {number} count   Number of pictures
     */
    preload(first, count)
    {
        const end = Math.min(first + count, this.pictures.length);

        this.images.forEach(({ image }, index) => {
            if (index >= first && index < end) {
                return;
            }

            // Stop downloading it
            if (!image.complete) {
                image.removeAttribute('src');
            }

            this.images.delete(index);
        });

        for (let index = first; index < end; index++) {
            this.load(index);
        }
    }

    /**
     *  Go to the specified picture
     *  @param {number} index
     */
    async seek(index)
    {
        this.setIndex(index);

        // Load one picture at a time (the slider may move quickly): the last selected one is loaded afterwards, see below
        if (this.seeking !== null) {
            return;
        }

        const seeking = Symbol('seeking');
        this.seeking = seeking;

        do {
            index = this.index;
            this.preload(index, 1);

            const image = await this.load(index);

            // Canceled: timelapse played, closed or replaced by the one of another date
            if (this.seeking !== seeking) {
                return;
            }

            this.printPicture(image);
        } while (this.index != index);

        this.seeking = null;
    }

    /**
     *  Go to the picture selected with the slider. The playback is suspended until the slider is released, see release()
     *  @param {number} index
     */
    slide(index)
    {
        if (this.playback !== null) {
            this.pause();
            this.suspended = true;
        }

        this.seek(index);
    }

    /**
     *  Resume the playback once the slider is released
     */
    release()
    {
        if (this.suspended) {
            this.play();
        }
    }

    /**
     *  Update the slider, the time and the position
     *  @param {number} index
     */
    setIndex(index)
    {
        this.index = index;

        $('#picture-slider').val(index);
        $('.timelapse-position').text(this.getTime(index) + ' ● ' + (index + 1) + '/' + this.pictures.length);
    }

    /**
     *  Print a loaded picture, or a message if it cannot be displayed
     *  @param {Image|null} image
     */
    printPicture(image)
    {
        $('#timelapse .timelapse-picture').html(image ?? '<p class="note">' + __('No picture available') + '</p>');
    }

    /**
     *  Select the number of pictures per second, also applied to the current playback
     *  @param {number} speed
     */
    setSpeed(speed)
    {
        this.speed = speed;
    }

    /**
     *  Play the timelapse from the current picture
     */
    async play()
    {
        const last = this.pictures.length - 1;

        // Another playback, or a pause, stops this one
        const playback = Symbol('playback');
        this.playback = playback;
        this.suspended = false;
        this.seeking = null;

        $('#timelapse-play-btn').hide();
        $('#timelapse-pause-btn').show();

        // Start again from the beginning if the last picture has been reached
        if (this.index >= last) {
            this.index = -1;
        }

        // Time at which the current picture has been printed
        let time = performance.now();

        while (this.index < last) {
            const index = this.index + 1;
            const delay = 1000 / parseInt($('#timelapse-speed-input').val());

            this.preload(index, this.preloadCount);

            // Wait for the time to print the next picture, and for this picture to be loaded
            const [image] = await Promise.all([
                this.load(index),
                new Promise(resolve => setTimeout(resolve, time + delay - performance.now()))
            ]);

            if (this.playback !== playback) {
                return;
            }

            // Keep a steady pace, but do not speed up to catch up the time spent waiting for a slow network
            time = Math.max(time + delay, performance.now() - delay);

            this.setIndex(index);

            // Skip the pictures that cannot be displayed: the previous one remains printed, unless the timelapse ends here
            if (image !== null || index == last) {
                this.printPicture(image);
            }
        }

        this.pause();
    }

    /**
     *  Pause the timelapse
     */
    pause()
    {
        this.playback = null;
        this.suspended = false;

        $('#timelapse-pause-btn').hide();
        $('#timelapse-play-btn').show();
    }

    /**
     *  Enter or leave the full screen
     */
    toggleFullscreen()
    {
        if (document.fullscreenElement !== null) {
            document.exitFullscreen();
        } else {
            // Rejected if the browser denies it: the timelapse already fills the page
            $('#timelapse')[0].requestFullscreen().catch(() => {});
        }
    }
}
