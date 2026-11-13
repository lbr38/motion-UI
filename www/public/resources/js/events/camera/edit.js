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

    if (!url) {
        return;
    }

    const requestId = ++streamInfoRequestId[stream];
    const resolutionField = $('.form-param[param-name="' + stream + '-stream-resolution"]');
    const framerateField = $('.form-param[param-name="' + stream + '-stream-framerate"]');

    // Add a veil on the stream fields and show loading icon
    resolutionField.css('opacity', '0.5');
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
            resolutionField.val(jsonValue.message.width + 'x' + jsonValue.message.height);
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
        resolutionField.css('opacity', '1');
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
