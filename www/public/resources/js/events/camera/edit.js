/**
 *  Event: show or hide the authentication fields in camera add / edit form
 */
$(document).on('change', '.basic-auth-switch', function () {
    $('.basic-auth-fields').toggle($(this).is(':checked'));
});

/**
 *  Event: enable ONVIF param in camera edit form
 */
$(document).on('click', '.form-param[param-name="onvif-enable"]', function () {
    // If checked, show additional ONVIF fields
    if ($(this).is(':checked')) {
        $('#onvif-fields').show();
    } else {
        $('#onvif-fields').hide();
    }
});

/**
 *  Event: enable timelapse param in camera edit form
 */
$(document).on('click', '.form-param[param-name="timelapse-enable"]', function () {
    // If checked, show the timelapse settings
    $('#timelapse-fields').toggleClass('hide', !$(this).is(':checked'));
});

/**
 *  Event: show the start and end times only if the timelapse images are captured during a time slot
 */
$(document).on('change', '.form-param[param-name="timelapse-period"]', function () {
    $('#timelapse-time-slot').toggleClass('hide', $(this).val() !== 'time-slot');
});

/**
 *  Event: enable monitoring param in camera edit form
 */
$(document).on('click', '.form-param[param-name="monitoring-enable"]', function () {
    // If checked, show the recipients
    $('#monitoring-fields').toggleClass('hide', !$(this).is(':checked'));
});

/**
 *  Event: warn that no email will be sent if there is no monitoring recipient
 */
$(document).on('change', '.form-param[param-name="monitoring-recipients"]', function () {
    $('#monitoring-no-recipient').toggleClass('hide', $(this).val().length > 0);
});

/**
 *  Return true if the URL is a Skaping page: the camera is a remote image, without video stream
 *  Same condition as RemoteImage::isRemoteImage() (PHP)
 */
function isRemoteImage(url)
{
    return /^https?:\/\/(www\.)?skaping\.com(\/|$)/i.test(url);
}

/**
 *  Event: hide the params that are only relevant for a video stream if the camera is a remote image
 */
$(document).on('input', '.form-param[param-name="main-stream-device"]', function () {
    $(this).closest('form').find('.video-stream-params').toggleClass('hide', isRemoteImage($(this).val()));
});

/**
 *  Return true if the value is a valid resolution (e.g. 1920x1080)
 *  Same condition as Resolution::check() (PHP)
 */
function isResolution(value)
{
    return /^[1-9][0-9]{1,4}x[1-9][0-9]{1,4}$/.test(value);
}

/**
 *  Convert the resolution fields to select2, in which the user can type a resolution that is not in the list
 */
function convertResolutionSelect(element)
{
    const options = myselect2.options('', true, false);

    $(element).select2(Object.assign({}, options, {
        closeOnSelect: true,
        // The resolution is required
        allowClear: false,
        // Only propose the typed value if it is a valid resolution
        createTag: function (params) {
            const term = (params.term || '').trim().toLowerCase();

            return isResolution(term) ? options.createTag.call(this, { term: term }) : null;
        },
        language: {
            noResults: function () {
                return __('Type the full resolution (e.g. 2304x1296)');
            }
        }
    }));
}

/**
 *  Select a resolution in the specified field, and add it to the list if it is not in it
 */
function setResolution(field, resolution)
{
    if (!isResolution(resolution)) {
        return;
    }

    const exists = field.find('option').filter(function () {
        return this.value === resolution;
    }).length > 0;

    if (!exists) {
        field.prepend(new Option(resolution, resolution));
    }

    // Let select2 display the new value
    field.val(resolution).trigger('change');
}

/**
 *  Last stream info request id, per stream ('main' or 'secondary')
 *  Used to ignore the responses of outdated requests (URL or credentials changed again in the meantime)
 */
var streamInfoRequestId = {
    'main': 0,
    'secondary': 0
};

/**
 *  Fetch stream info (resolution, framerate) from the URL of the specified stream ('main' or 'secondary')
 *  and fill the corresponding fields
 */
function fetchStreamInfo(stream)
{
    const username = $('.form-param[param-name="username"]').val();
    const password = $('.form-param[param-name="password"]').val();
    var url = $('.form-param[param-name="' + stream + '-stream-device"]').val();

    // Nothing to fetch, or remote image: there is no video stream
    if (!url || isRemoteImage(url)) {
        return;
    }

    const requestId = ++streamInfoRequestId[stream];
    const resolutionField = $('.form-param[param-name="' + stream + '-stream-resolution"]');
    // The select itself is hidden by select2
    const resolutionContainer = resolutionField.next('.select2-container');
    const framerateField = $('.form-param[param-name="' + stream + '-stream-framerate"]');

    // Add a veil on the stream fields and show loading icon
    resolutionContainer.css('opacity', '0.5');
    framerateField.css('opacity', '0.5');
    $('.' + stream + '-stream-resolution-loading').removeClass('hide');
    $('.' + stream + '-stream-framerate-loading').removeClass('hide');

    if (username && password) {
        // Add username and password to the URL
        const credentials = encodeURIComponent(username) + ':' + encodeURIComponent(password) + '@';
        url = url.replace('rtsp://', 'rtsp://' + credentials);
        url = url.replace('http://', 'http://' + credentials);
        url = url.replace('https://', 'https://' + credentials);
    }

    ajaxRequest(
        // Controller:
        'camera/stream',
        // Action:
        'getInfo',
        // Data:
        {
            url: url
        },
        // Print success alert:
        false,
        // Print error alert:
        false
    ).then(function () {
        // Ignore the response if a newer request has been sent for this stream
        if (requestId !== streamInfoRequestId[stream]) {
            return;
        }

        // If width and height are returned, set the resolution field
        if (jsonValue.message.width && jsonValue.message.height) {
            setResolution(resolutionField, jsonValue.message.width + 'x' + jsonValue.message.height);
        }

        // If frame rate is returned, set the framerate field
        if (jsonValue.message.avg_frame_rate) {
            // Calculate the frame rate by dividing the fraction and round the result
            const parts = jsonValue.message.avg_frame_rate.split('/');
            const frameRate = Math.round(parseFloat(parts[0]) / parseFloat(parts[1] || 1));
            framerateField.val(frameRate);
        }
    }).catch(function () {
        // Stream info could not be retrieved (unreachable URL, timeout...), keep the current values
    }).finally(function () {
        // Only the latest request removes the veil and the loading icon
        if (requestId !== streamInfoRequestId[stream]) {
            return;
        }

        // Remove the veil on the stream fields and hide loading icon
        $('.' + stream + '-stream-resolution-loading').addClass('hide');
        $('.' + stream + '-stream-framerate-loading').addClass('hide');
        resolutionContainer.css('opacity', '1');
        framerateField.css('opacity', '1');
    });
}

/**
 *  Event: on stream URL change in camera add / edit form, fetch the info of this stream only
 */
$(document).on('change', '.form-param[param-name="main-stream-device"]', function () {
    fetchStreamInfo('main');
});
$(document).on('change', '.form-param[param-name="secondary-stream-device"]', function () {
    fetchStreamInfo('secondary');
});

/**
 *  Event: on credentials change in camera add / edit form, fetch the info of both streams
 */
$(document).on('change', '.form-param[param-name="username"], .form-param[param-name="password"]', function () {
    fetchStreamInfo('main');
    fetchStreamInfo('secondary');
});
