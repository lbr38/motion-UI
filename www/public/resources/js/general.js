/**
 *  Open websocket connection with server
 */
websocket_client();

/**
 *  Event: get panel
 */
$(document).on('click','.get-panel-btn',function () {
    mypanel.get($(this).attr('panel'));
});

/**
 *  Slide panel closing
 */
$(document).on('click','.slide-panel-close-btn',function () {
    mypanel.close($(this).attr('slide-panel'));
});

/**
 *  Event: show general log details
 */
$(document).on('click','.general-log-show-info-btn',function () {
    var id = $(this).attr('log-id');

    $('pre.general-log-details[log-id="' + id + '"]').toggle();
});

/**
 *  Event: mark general log as read
 */
$(document).on('click','.general-log-acquit-btn',function () {
    var id = $(this).attr('log-id');

    ajaxRequest(
        // Controller:
        'general',
        // Action:
        'acquit-log',
        // Data:
        {
            id: id
        },
        // Print success alert:
        false,
        // Print error alert:
        true,
        // Reload containers:
        ['header/general-log-messages']
    );
});

/**
 *  Event: close request log details
 */
$(document).on('click','.modal-window-close-btn',function () {
    $('.modal-window-container[modal="' + $(this).attr('modal') + '"]').remove();
});

/**
 *  Event: go to the top or to the bottom of the content of a modal window
 */
$(document).on('click','.modal-window-top-btn',function () {
    mymodal.scroll($(this).attr('modal'), 'top');
});
$(document).on('click','.modal-window-bottom-btn',function () {
    mymodal.scroll($(this).attr('modal'), 'bottom');
});

/**
 *  Event: show or hide the go to the top/bottom buttons of the modal windows when the window is resized
 */
$(window).on('resize', function () {
    $('.modal-window-container[modal]').each(function () {
        mymodal.updateScrollBtns($(this).attr('modal'));
    });
});

/**
 *  Event: close the last opened element (select2 dropdown, media files viewer, timelapse, confirm box, modal window or panel) on escape button press
 *  The other ones stay opened (e.g. the panel being edited behind a modal window)
 */
let select2Opened = false;

// Select2 closes its dropdown as soon as the button is pressed: check it before (capture phase)
document.addEventListener('keydown', function (e) {
    if (e.key === "Escape" && !e.repeat) {
        select2Opened = $('.select2-container--open').length > 0;
    }
}, true);

$(document).keyup(function (e) {
    if (e.key === "Escape") {
        myalert.close();

        if (select2Opened) {
            // Still opened if it did not have the focus
            $('.select2-container--open').prev('select').select2('close');
        } else if ($('#event-viewer').length > 0 && !mymotionviewer.isConfirming()) {
            mymotionviewer.close();
        } else if ($('#timelapse').length > 0) {
            mycameratimelapse.close();
        } else if ($('.confirm-box').length > 0) {
            myconfirmbox.close();
        } else if ($('.modal-window-container').length > 0) {
            $('.modal-window-container').last().remove();
        } else {
            mypanel.close($('.slide-panel-container').last().attr('slide-panel'));
        }
    }
});

/**
 *  Event: print a copy icon on element with .copy class
 */
$(document).on('mouseenter','.copy',function () {
    // If the element is a <pre> tag, the copy icon is in the top right corner
    if ($(this).is('pre')) {
        $(this).append('<img src="/assets/icons/duplicate.svg" class="icon-lowopacity icon-copy-top-right margin-left-5" title="' + __('Copy to clipboard') + '">');
    } else {
        $(this).append('<img src="/assets/icons/duplicate.svg" class="icon-lowopacity icon-copy margin-left-5" title="' + __('Copy to clipboard') + '">');
    }
});

/**
 *  Event: remove copy icon on element with .copy class
 */
$(document).on('mouseleave','.copy',function () {
    $(this).find('.icon-copy').remove();
    $(this).find('.icon-copy-top-right').remove();
});

/**
 *  Event: copy parent text on click on element with .icon-copy class
 */
$(document).on('click','.icon-copy, .icon-copy-top-right',function (e) {
    // Prevent parent to be triggered
    e.stopPropagation();

    var text = $(this).parent().text().trim();

    navigator.clipboard.writeText(text).then(() => {
        myalert.print(__('Copied to clipboard'), 'success');
    },() => {
        myalert.print(__('Failed to copy'), 'error');
    });
});

/**
 *  Event: copy on click on element with .copy-input-onclick class
 */
$(document).on('click','.copy-input-onclick',function (e) {
    var text = $(this).val().trim();

    navigator.clipboard.writeText(text).then(() => {
        myalert.print(__('Copied to clipboard'), 'success');
    },() => {
        myalert.print(__('Failed to copy'), 'error');
    });
});

/**
 *  Event: click on a reloadable table page number
 */
$(document).on('click','.reloadable-table-page-btn',function () {
    /**
     *  Get table name and offset from parent
     */
    var table = $(this).parents('.reloadable-table').attr('table');
    var page = $(this).attr('page');

    /**
     *  Calculate offset from the number of items per page (10 by default)
     */
    var perPage = parseInt($(this).parents('.reloadable-table').attr('per-page')) || 10;
    offset = parseInt(page) * perPage - perPage;

    /**
     *  If offset is negative, set it to 0
     */
    if (offset < 0) {
        offset = 0;
    }

    /**
     *  Set cookie for PHP to load the right content
     *  e.g tables/tasks/list-done/offset
     */
    mycookie.set('tables/' + table + '/offset', offset, 1);

    mytable.reload(table, offset).then(() => {
        const element = $('.reloadable-table[table="' + table + '"]')[0];

        // Tables with the 'scroll-top' attribute (long tables): go back to the top of the table if it is no longer visible
        if (element && element.hasAttribute('scroll-top') && element.getBoundingClientRect().top < 0) {
            element.scrollIntoView();
        }
    });
});
