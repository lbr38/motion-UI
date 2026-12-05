/**
 *  Give the events list the same events and media files as its new content, in the same order, before it is updated
 *  Its elements are updated according to their position: when the list shifts (e.g. new event), an event would otherwise become another one,
 *  and a selected media file would become another one
 */
function alignEventsList(html) {
    const list = document.querySelector('#events-captures-div');
    const newList = new DOMParser().parseFromString(html, 'text/html').querySelector('#events-captures-div');

    if (newList === null) {
        return;
    }

    alignItems(list, newList, '.event-container', 'event-id');

    newList.querySelectorAll('.event-container').forEach(newEvent => {
        const event = list.querySelector('.event-container[event-id="' + newEvent.getAttribute('event-id') + '"]');

        if (event !== null) {
            alignItems(event, newEvent, '.event-row[file-id]', 'file-id');
        }
    });
}

/**
 *  Remove the items that are not in the new list and add the missing ones, each one with the blank text following it
 */
function alignItems(list, newList, selector, idAttribute) {
    const items = new Map([...list.querySelectorAll(selector)].map(item => [item.getAttribute(idAttribute), item]));
    const newItems = [...newList.querySelectorAll(selector)];
    const newIds = newItems.map(item => item.getAttribute(idAttribute));

    items.forEach((item, id) => {
        if (!newIds.includes(id)) {
            if (item.nextSibling !== null && item.nextSibling.nodeType === Node.TEXT_NODE) {
                item.nextSibling.remove();
            }

            item.remove();
            items.delete(id);
        }
    });

    // The lists have nothing in common (e.g. another date): nothing to preserve
    if (items.size === 0) {
        return;
    }

    let previous = null;

    newItems.forEach((newItem, index) => {
        let item = items.get(newIds[index]);

        if (item === undefined) {
            item = document.importNode(newItem, true);

            if (previous === null) {
                items.values().next().value.before(item, '\n');
            } else {
                previous.after('\n', item);
            }
        }

        previous = item;
    });
}

/**
 *  Date selected by the user, empty if no date is selected: today's events are then printed, and the list moves on to the next day after midnight
 */
let selectedEventDate = '';

/**
 *  Timeout before taking the new date into account, null if the user is not changing it
 */
let eventDateTimeout = null;

/**
 *  Number of the last request sent to load the events list
 */
let eventsListRequest = 0;

/**
 *  Time of the server when the page has been loaded: the events are dated with it, and the browser may be in another timezone
 */
const serverTime = moment.parseZone($('.event-date-input').attr('server-time'));
const loadTime = Date.now();

/**
 *  Return the current date of the server
 */
function getCurrentDate() {
    return serverTime.clone().add(Date.now() - loadTime, 'ms').format('YYYY-MM-DD');
}

/**
 *  Prevent a date in the future from being selected
 */
function limitEventDate() {
    const input = $('.event-date-input');
    const currentDate = getCurrentDate();

    // Only set it when it changes (after midnight): the browser forgets the digits being typed each time it is set
    if (input.attr('max') != currentDate) {
        input.attr('max', currentDate);
    }

    $('.event-date-btn.pagination-btn-next').prop('disabled', input.val() >= currentDate);
}

/**
 *  Print the selected date in the date field, or the current one if no date is selected, unless the user is changing it
 */
function printEventDate() {
    if (eventDateTimeout === null) {
        $('.event-date-input:not(:focus)').val(selectedEventDate || getCurrentDate());
    }

    limitEventDate();
}

/**
 *  Save the selected date and cameras in cookies for 15 minutes, for PHP to load the right events
 */
function saveEventsFilters() {
    const selectedCameras = $('select#events-filter-cameras').val();

    if (selectedEventDate) {
        mycookie.set('event-date', selectedEventDate, 1/96); // 15 minutes
    } else {
        mycookie.delete('event-date');
    }

    if (selectedCameras && selectedCameras.length > 0) {
        mycookie.set('tmp/events-filter-cameras', selectedCameras.join(','), 1/96); // 15 minutes
    } else {
        mycookie.delete('tmp/events-filter-cameras');
    }
}

/**
 *  Initialize the date filter
 */
document.addEventListener("DOMContentLoaded", function () {
    // Date selected during a previous visit of the page, if less than 15 minutes ago
    selectedEventDate = mycookie.get('event-date');

    // The next day can be selected as soon as it begins, even if the page is not reloaded
    limitEventDate();
    setInterval(limitEventDate, 60000);
});

/**
 *  Event: the events list is about to be loaded, whatever the reason (date or page changed, media deleted, new event...)
 */
$.ajaxPrefilter(function (options) {
    const params = new URLSearchParams(options.data);

    if ($('.event-date-input').length == 0 || (params.get('container') != 'motion/events/list' && params.get('table') != 'motion/events')) {
        return;
    }

    // The cookies may have expired since the date and cameras have been selected, save them again so that the list matches the selection
    saveEventsFilters();

    // Only take the answer to the last request into account: a day with many events takes longer to load, it would replace the one selected after it
    const request = ++eventsListRequest;
    const success = options.success;

    options.success = function (...args) {
        if (request == eventsListRequest) {
            success(...args);
            printEventDate();
        }
    };
});

/**
 *  Event: select events date
 */
$(document).on('change','.event-date-input',function () {
    limitEventDate();

    // Wait for the user to stop changing the date (several clicks, date being typed): the events of the days passed over must not be marked as seen
    clearTimeout(eventDateTimeout);

    eventDateTimeout = setTimeout(() => {
        const date = $(this).val();

        eventDateTimeout = null;

        // Ignore incomplete dates and dates in the future, which can still be typed with the keyboard
        if (!this.validity.valid) {
            printEventDate();
            return;
        }

        // Selecting the current day is the same as not selecting any date
        selectedEventDate = (date == getCurrentDate()) ? '' : date;

        // Delete tables/motion/events/offset cookie to reset pagination to the first page after reloading events list
        mycookie.delete('tables/motion/events/offset');

        // Reload events list
        mycontainer.reload('motion/events/list');
    }, 300);
});

/**
 *  Event: the user leaves the date field, print the selected date again if the one that was typed has been ignored
 */
$(document).on('blur','.event-date-input',function () {
    printEventDate();
});

/**
 *  Event: select the previous or the next day
 */
$(document).on('click','.event-date-btn',function () {
    const days = $(this).hasClass('pagination-btn-next') ? 1 : -1;
    const date = moment($('.event-date-input').val()).add(days, 'days');

    $('.event-date-input').val(date.format('YYYY-MM-DD')).trigger('change');
});

/**
 *  Event: select the last day having events, when there is none on the selected one
 */
$(document).on('click','.event-previous-date-btn',function () {
    $('.event-date-input').val($(this).attr('event-date')).trigger('change');
});

/**
 *  Event: filter events by camera
 */
$(document).on('change','select#events-filter-cameras',function () {
    // Delete tables/motion/events/offset cookie to reset pagination to the first page after reloading events list
    mycookie.delete('tables/motion/events/offset');

    // Reload events list
    mycontainer.reload('motion/events/list');
});

/**
 *  Event: show all the media files of an event, or only the first ones
 */
$(document).on('click','.event-show-files-btn',function () {
    const event = $(this).closest('.event-container');

    event.find('.event-camera').toggleClass('event-camera-expanded');

    // Do not leave the user in the middle of the next events
    if (!event.find('.event-camera').hasClass('event-camera-expanded') && event[0].getBoundingClientRect().top < 0) {
        event[0].scrollIntoView();
    }
});

/**
 *  Event: view a media file
 */
$(document).on('click','.event-media-link',function (e) {
    // Let the browser open the file in a new tab or window
    if (e.ctrlKey || e.metaKey || e.shiftKey) {
        return;
    }

    e.preventDefault();
    mymotionviewer.open(this);
});

/**
 *  Events: buttons of the media files viewer
 */
$(document).on('click','.event-viewer-close-btn',function () {
    mymotionviewer.close();
});
$(document).on('click','.event-viewer-previous-btn',function () {
    mymotionviewer.previous();
});
$(document).on('click','.event-viewer-next-btn',function () {
    mymotionviewer.next();
});
$(document).on('click','.event-viewer-download-btn',function () {
    mymotionviewer.download();
});
$(document).on('click','.event-viewer-delete-btn',function () {
    mymotionviewer.delete();
});

/**
 *  Event: keyboard shortcuts of the media files viewer
 *  Delete key to delete the file (enter key to confirm), arrow keys for the previous and next one, space bar to play or pause the video
 */
$(document).on('keydown',function (e) {
    if (!mymotionviewer.isOpened()) {
        return;
    }

    if (e.key == 'Delete' && !e.repeat) {
        mymotionviewer.delete();
    }

    if (e.key == 'Enter' && !e.repeat && mymotionviewer.isConfirming()) {
        // Do not also click on the button having the focus
        e.preventDefault();
        mymotionviewer.confirmDelete();
    }

    // If the video has the focus, the browser already handles the other keys: the arrow keys then move its time bar
    if ($(e.target).is('video')) {
        return;
    }

    // If a button has the focus, the space bar clicks on it
    if (e.key == ' ' && !$(e.target).is('button')) {
        e.preventDefault();
        mymotionviewer.togglePlay();
    }

    if (e.key == 'ArrowLeft') {
        mymotionviewer.previous();
    }

    if (e.key == 'ArrowRight') {
        mymotionviewer.next();
    }
});

/**
 *  Event: acquit all events
 */
$(document).on('click','.acquit-events-btn',function () {
    myalert.print(__('Acquitting all events, please wait...'));

    ajaxRequest(
        // Controller:
        'motion',
        // Action:
        'acquit-events',
        // Data:
        {},
        // Print success alert:
        true,
        // Print error alert:
        true
    ).then(function () {
        mycontainer.reload('buttons/bottom');

        // Remove all 'New' labels from events list
        $('.event-container').removeClass('new-event');

        // Remove all 'unacquitted' classes from events list
        $('.acquit-events-btn').remove();
    });
});
