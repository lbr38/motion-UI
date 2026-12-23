/**
 *  Full screen viewer for the media files (movies and pictures) of an event
 */
class Viewer
{
    constructor()
    {
        // Event being viewed, its media files (links of the events list) and the Id of the file being viewed
        this.event = null;
        this.files = [];
        this.fileId = null;

        // Id of the box to confirm the deletion of the file being viewed: it is printed above the viewer (see motionui.css)
        this.confirmBoxId = 'delete-viewed-media';

        // The back button (e.g. on a phone) closes the viewer instead of leaving the page, see open()
        window.addEventListener('popstate', () => this.remove());
    }

    /**
     *  Return true if the viewer is opened
     */
    isOpened()
    {
        return $('#event-viewer').length > 0;
    }

    /**
     *  Open the viewer with the specified media file (link of the events list)
     *  @param {Element} link
     */
    open(link)
    {
        const html = '<div id="event-viewer" tabindex="-1">'
        + '<div class="event-viewer-header">'
        + '<div>'
        + '<p class="event-viewer-camera uppercase"></p>'
        + '<p class="event-viewer-position mediumopacity-cst"></p>'
        + '</div>'
        + '<button type="button" class="event-viewer-btn event-viewer-close-btn" title="' + __('Close') + '"><img src="/assets/icons/close.svg" /></button>'
        + '</div>'
        + '<div class="event-viewer-media">'
        + '<video controls playsinline controlslist="nodownload"></video>'
        + '<img />'
        + '<p class="event-viewer-error">' + __('Your browser cannot play this video, but you can download it.') + '</p>'
        + '</div>'
        + '<div class="event-viewer-footer">'
        + '<p class="event-viewer-infos mediumopacity-cst"></p>'
        + '<div>'
        + '<button type="button" class="event-viewer-btn event-viewer-previous-btn" title="' + __('Previous') + '"><img src="/assets/icons/previous.svg" /></button>'
        + '<button type="button" class="event-viewer-btn event-viewer-download-btn" title="' + __('Download') + '"><img src="/assets/icons/download.svg" /></button>'
        + '<button type="button" class="event-viewer-btn event-viewer-delete-btn" title="' + __('Delete') + '"><img src="/assets/icons/trash.svg" /></button>'
        + '<button type="button" class="event-viewer-btn event-viewer-next-btn" title="' + __('Next') + '"><img src="/assets/icons/next.svg" /></button>'
        + '</div>'
        + '</div>'
        + '</div>';

        $('body').append(html);

        this.video = $('#event-viewer video')[0];

        // An event is cut into several movies: play them one after the other
        this.video.addEventListener('ended', () => this.next());
        this.video.addEventListener('error', () => this.showError());

        this.handleSwipe($('#event-viewer')[0]);

        this.event = $(link).closest('.event-container').attr('event-id');
        this.show(link);

        // The page behind no longer has the focus: the keyboard must control the viewer
        $('#event-viewer').trigger('focus');

        history.pushState({ viewer: true }, '');
    }

    /**
     *  Close the viewer
     */
    close()
    {
        // Leave the history entry added when opening the viewer, which removes it (see constructor())
        history.back();
    }

    /**
     *  Remove the viewer from the page
     */
    remove()
    {
        if (!this.isOpened()) {
            return;
        }

        // Stop downloading the movie
        this.video.removeAttribute('src');
        this.video.load();

        $('#event-viewer').remove();

        // The deletion of the file being viewed is canceled. Its box may have replaced the one of the selected files, if any: print it again
        if (this.isConfirming() || $('#confirm-box').length == 0) {
            printMediaSelection();
        }

        // Give the focus back to the last viewed file in the list
        $('.event-media-link[file-id="' + this.fileId + '"]').first().each(function () {
            this.focus({ preventScroll: true });
        });
    }

    /**
     *  Print a media file
     *  @param {Element} link
     */
    show(link)
    {
        const viewer = $('#event-viewer');
        const isMovie = $(link).attr('file-type') == 'movie';

        // The deletion being confirmed is the one of the previous file
        this.cancelDelete();

        this.fileId = $(link).attr('file-id');

        // Always use the same video element: the browser allows it to play the next movies as the user has started the first one,
        // and it remains in full screen
        viewer.removeAttr('error');
        viewer.find('video').toggle(isMovie);
        viewer.find('.event-viewer-media img').toggle(!isMovie);

        if (isMovie) {
            this.video.poster = $(link).find('.event-media-thumbnail').attr('src') ?? '';
            this.video.src = $(link).attr('href');
            // Rejected if the movie cannot be played (see the error event) or if another one is printed in the meantime
            this.video.play().catch(() => {});
        } else {
            this.video.pause();
            viewer.find('.event-viewer-media img').attr('src', $(link).attr('href'));
        }

        this.update();
    }

    /**
     *  Print the thumbnail of the movie and an error message, if the browser cannot play this movie (e.g. H.265)
     */
    showError()
    {
        const viewer = $('#event-viewer');
        const thumbnail = $(this.video).attr('poster');

        viewer.attr('error', '');
        viewer.find('video').hide();
        viewer.find('.event-viewer-media img').attr('src', thumbnail).toggle(thumbnail != '');
    }

    /**
     *  Return the media files of the event, and the index of the one being viewed
     *  The list may have been reloaded since the viewer is opened: new files (event in progress), or event no longer on the page
     */
    getFiles()
    {
        const files = $('.event-container[event-id="' + this.event + '"] .event-media-link').toArray();

        if (files.some(file => $(file).attr('file-id') == this.fileId)) {
            this.files = files;
        }

        return [this.files, this.files.findIndex(file => $(file).attr('file-id') == this.fileId)];
    }

    /**
     *  Update the informations and the buttons, also called when the events list has been reloaded
     */
    update()
    {
        if (!this.isOpened()) {
            return;
        }

        const [files, index] = this.getFiles();
        const file = $(files[index]);
        const viewer = $('#event-viewer');

        viewer.find('.event-viewer-camera').text(file.attr('camera'));
        viewer.find('.event-viewer-position').text(file.attr('time') + ' ● ' + (index + 1) + '/' + files.length);
        viewer.find('.event-viewer-infos').text(file.attr('infos'));
        viewer.find('.event-viewer-delete-btn').toggle(this.isDeletable(files[index]));
        viewer.find('.event-viewer-previous-btn').prop('disabled', index <= 0);
        viewer.find('.event-viewer-next-btn').prop('disabled', index >= files.length - 1);
    }

    /**
     *  Print the previous or the next media file of the event, if any
     */
    previous()
    {
        this.move(-1);
    }

    next()
    {
        this.move(1);
    }

    move(step)
    {
        const [files, index] = this.getFiles();

        if (files[index + step] !== undefined) {
            this.show(files[index + step]);
        }
    }

    /**
     *  Download the media file being viewed
     */
    download()
    {
        const [files, index] = this.getFiles();

        mymotionmedia.download(files[index]);
    }

    /**
     *  Return true if the user is allowed to delete the specified media file (link of the events list)
     *  @param {Element} link
     */
    isDeletable(link)
    {
        return $(link).closest('.event-row').is('[deletable]');
    }

    /**
     *  Delete the media file being viewed, once confirmed, then print the next one (or the previous one if it was the last one)
     */
    delete()
    {
        const [files, index] = this.getFiles();
        const fileId = this.fileId;

        if (!this.isDeletable(files[index])) {
            return;
        }

        // The confirm box is not visible in full screen, and the next movie must not be played in the meantime
        if (document.fullscreenElement !== null) {
            document.exitFullscreen();
        }

        this.video.pause();

        mymotionmedia.delete(files[index], this.confirmBoxId, () => this.removeFile(fileId));
    }

    /**
     *  Return true if the user is being asked to confirm the deletion of the file being viewed
     */
    isConfirming()
    {
        return $('#confirm-box').attr('confirm-box-id') == this.confirmBoxId;
    }

    /**
     *  Confirm or cancel the deletion of the file being viewed
     */
    confirmDelete()
    {
        $('#confirm-box .confirm-box-btn').trigger('click');
    }

    cancelDelete()
    {
        if (this.isConfirming()) {
            myconfirmbox.close();
        }
    }

    /**
     *  Remove a deleted media file from the viewer
     *  @param {string} fileId
     */
    removeFile(fileId)
    {
        if (!this.isOpened()) {
            return;
        }

        // The deleted file is no longer in the list: these are the files known before its deletion
        const [files, index] = this.getFiles();
        const file = files[index + 1] ?? files[index - 1];

        this.files = files.filter(file => $(file).attr('file-id') != fileId);

        // Another file may have been printed in the meantime
        if (this.fileId != fileId) {
            this.update();
        } else if (file !== undefined) {
            this.show(file);
        } else {
            this.close();
        }
    }

    /**
     *  Play or pause the movie being viewed
     */
    togglePlay()
    {
        // Pictures, and movies that the browser cannot play
        if (!$(this.video).is(':visible')) {
            return;
        }

        if (this.video.paused) {
            this.video.play().catch(() => {});
        } else {
            this.video.pause();
        }
    }

    /**
     *  Print the previous or the next media file when the user swipes to the right or to the left
     *  @param {Element} element
     */
    handleSwipe(element)
    {
        let start = null;

        element.addEventListener('touchstart', (e) => {
            const touch = e.touches[0];

            // Ignore the zoom gestures, the moves inside a zoomed page and the ones on the time bar of the video, at its bottom
            if (e.touches.length > 1 || window.visualViewport.scale > 1 || (e.target == this.video && touch.clientY > this.video.getBoundingClientRect().bottom - 80)) {
                start = null;
                return;
            }

            start = { x: touch.clientX, y: touch.clientY };
        }, { passive: true });

        // Prevent the browser from handling the move as well: previous page, page refresh, and next tap ignored
        element.addEventListener('touchmove', (e) => {
            if (start !== null && e.cancelable && Math.hypot(e.touches[0].clientX - start.x, e.touches[0].clientY - start.y) > 10) {
                e.preventDefault();
            }
        }, { passive: false });

        element.addEventListener('touchend', (e) => {
            if (start === null) {
                return;
            }

            const x = e.changedTouches[0].clientX - start.x;
            const y = e.changedTouches[0].clientY - start.y;

            start = null;

            if (Math.abs(x) > 50 && Math.abs(x) > Math.abs(y) * 2) {
                this.move(x < 0 ? 1 : -1);
            }
        }, { passive: true });
    }
}
