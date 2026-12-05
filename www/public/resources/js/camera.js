$(document).ready(function () {
    loadStream();

    /**
     *  Setting live grid layout
     */
    setLiveGridLayout(localStorage.getItem('liveGridLayout') ?? 3);
});

/**
 *  Set the number of cameras per row
 *  On the page itself: the grid and its layout buttons are replaced each time the cameras are reloaded
 *  @param {*} columns
 */
function setLiveGridLayout(columns)
{
    $(':root').css('--live-grid-columns', columns).attr('live-grid-columns', columns);
}

/**
 *  Load stream page (cameras image and timestamp)
 */
async function loadStream()
{
    await loadCameras(null, true);
    reloadTimestamp();
}

/**
 * Load cameras stream
 * @param {*} cameraId 
 * @param {*} disconnect 
 * @returns 
 */
async function loadCameras(cameraId = null, disconnect = false)
{
    // Disconnect all existing camera connections if requested
    if (disconnect) {
        console.info('Disconnecting all existing camera connections');

        if (window.cameraInstances) {
            for (const [id, cameraInstance] of Object.entries(window.cameraInstances)) {
                console.info('Disconnecting camera #' + id);

                Camera.safeDisconnect(cameraInstance, id);
            }
        }
    }

    // Initialize window.cameraInstances if it does not exist
    if (!window.cameraInstances) {
        window.cameraInstances = {};
    }

    // Quit if there is no camera to load
    if ($('.camera-container').length == 0) {
        return;
    }

    /**
     *  If a camera id is provided, then load only this camera
     *  Otherwise, load all cameras
     */
    if (cameraId != null) {
        var cameraContainers = $('.camera-container[camera-id="' + cameraId + '"]').toArray();
    } else {
        // For each camera container, load the camera image and hide the loading div
        var cameraContainers = $('.camera-container').toArray();
    }

    await Promise.all(cameraContainers.map(async(container) => {
        // If the video stream is disabled for this camera (has attribute "disabled"), then ignore it
        if ($(container).find('div.camera-image').find('video').attr('disabled')) {
            return;
        }

        // Retrieve camera Id
        const cameraId = $(container).find('div.camera-image').attr('camera-id');

        // Instantiate Camera class and connect if not already done
        if (!window.cameraInstances[cameraId]) {
            window.cameraInstances[cameraId] = new Camera(cameraId);
            window.cameraInstances[cameraId].connect();
        }
    }));
}

/**
 * Update camera timestamp
 * @returns
 */
function reloadTimestamp()
{
    /**
     *  Quit if there is no timestamp to reload
     */
    if ($('.camera-image').find('p.camera-image-timestamp').length == 0) {
        return;
    }
    // console.log(Intl.DateTimeFormat().resolvedOptions().timeZone)

    /**
     *  Refresh timestamp every second
     */
    setInterval(function () {
        /**
         *  Get date and time to YYYY-MM-DD HH:MM:SS format, with system timezone
         */
        var date = new Date();
        var year = date.getFullYear();
        var month = (date.getMonth() + 1).toString().padStart(2, '0');
        var day = date.getDate().toString().padStart(2, '0');
        var hours = date.getHours().toString().padStart(2, '0');
        var minutes = date.getMinutes().toString().padStart(2, '0');
        var seconds = date.getSeconds().toString().padStart(2, '0');
        var dateTime = year + '-' + month + '-' + day + ' ' + hours + ':' + minutes + ':' + seconds;

        // A remote image displays the date of its picture instead (see ImageConnect.js)
        $('.camera-image:not([stream-technology="image"])').find('p.camera-image-timestamp').each(function () {
            $(this).text(dateTime);
        });
    }, 1000);
}

/**
 *  Event: change live grid layout
 */
$(document).on('click','.live-layout-btn',function () {
    const gridLayout = $(this).attr('columns');

    setLiveGridLayout(gridLayout);

    localStorage.setItem('liveGridLayout', gridLayout);
});

/**
 *  Event: show/hide additional 'motion url' field if refresh > 0 and motion detection is enabled
 */
$(document).on('click', 'input[type=checkbox][param-name="motion-detection-enable"]', function () {
    // Retrieve parent form name
    var form = '#' + $(this).closest('form').attr('id');
    var refresh = $(form).find('input.form-param[param-name="refresh"]').val();

    if ($(this).is(':checked') && refresh > 0) {
        $(form).find('.motion-url-field').show();
    } else {
        $(form).find('.motion-url-field').hide();
    }
});
$(document).on('change', 'input.form-param[param-name="refresh"]', function () {
    // Retrieve parent form name
    var form = '#' + $(this).closest('form').attr('id');
    var refresh = $(this).val();
    var motionDetectionEnable = $(form).find('input[type=checkbox][param-name="motion-detection-enable"]').is(':checked');

    if (motionDetectionEnable && refresh > 0) {
        $(form).find('.motion-url-field').show();
    } else {
        $(form).find('.motion-url-field').hide();
    }
});

function getFormParams(form)
{
    var params = {};

    /**
     *  Search all inputs with class 'form-param' in the form
     */
    $(form).find('.form-param').each(function () {
        // Getting param name in the 'param-name' attribute of each input
        var param_name = $(this).attr('param-name');

        /**
         *  If input is a checkbox and it is checked then its value is 'true'
         *  Else its value is 'false'
         */
        if ($(this).attr('type') == 'checkbox') {
            if ($(this).is(":checked")) {
                var param_value = 'true';
            } else {
                var param_value = 'false';
            }

        /**
         *  If input is not a checkbox then get its value
         */
        } else {
            var param_value = $(this).val();
        }

        params[param_name] = param_value;
    });

    // Return the params
    return params;
}

/**
 *  Event: Add a new camera
 */
$(document).on('submit','#new-camera-form',function () {
    event.preventDefault();

    // Get form params
    params = getFormParams('#new-camera-form');

    ajaxRequest(
        // Controller:
        'camera',
        // Action:
        'add',
        // Data:
        {
            params: params
        },
        // Print success alert:
        true,
        // Print error alert:
        true
    ).then(function () {
        mycontainer.reload('cameras/list');

        setTimeout(function () {
            loadStream();
        }, 1000);
    });

    return false;
});

/**
 *  Event: edit camera global settings
 */
$(document).on('submit','#edit-global-settings-form',function () {
    event.preventDefault();

    var id = $(this).attr('camera-id');

    // Get form params
    params = getFormParams('#edit-global-settings-form');

    ajaxRequest(
        // Controller:
        'camera',
        // Action:
        'edit-global-settings',
        // Data:
        {
            id: id,
            params: params
        },
        // Print success alert:
        true,
        // Print error alert:
        true,
        // Reload containers:
        [ 'cameras/list' ]
    ).then(function () {
        reloadEditForm(id);
        setTimeout(function () {
            loadStream();
        }, 1000);
    });

    return false;
});

/**
 *  Event: Delete a camera
 */
$(document).on('click','.delete-camera-btn',function () {
    var cameraId = $(this).attr('camera-id');

    myconfirmbox.print(
        {
            'title': __('Delete camera'),
            'message': __('Are you sure you want to delete this camera?'),
            'buttons': [
            {
                'text': __('Delete'),
                'color': 'red',
                'callback': function () {
                    ajaxRequest(
                        // Controller:
                        'camera',
                        // Action:
                        'delete',
                        // Data:
                        {
                            cameraId: cameraId,
                        },
                        // Print success alert:
                        true,
                        // Print error alert:
                        true
                    ).then(function () {
                        mypanel.close('camera/edit');

                        // Disconnect the camera, otherwise its stream or picture would still be requested
                        Camera.safeDisconnect(window.cameraInstances[cameraId], cameraId);

                        // Remove camera container
                        $('.camera-container[camera-id="' + cameraId + '"]').remove();
                    });
                }
            }]
        }
    );
});

/**
 *  Event: show camera configuration form
 */
$(document).on('click','.configure-camera-btn',function () {
    var cameraId = $(this).attr('camera-id');

    mypanel.get('camera/edit', {'id': cameraId});
});

/**
 *  Event: exit browser fullscreen mode (Esc key)
 *  This is different than clicking the close button
 */
$(document).on('fullscreenchange' ,function () {
    // If fullscreen mode is exited, show or hide some elements and buttons that are available or hidden in normal mode
    if (!document.fullscreenElement) {
        $('.fullscreen-close-btn').hide();
        $('.fullscreen-btn').css('display', 'flex');
        $('.timelapse-camera-btn').css('display', 'flex');
    }
});

/**
 * Ajax: reload camera configuration form
 * @param {*} id
 */
function reloadEditForm(id)
{
    setTimeout(function () {
        ajaxRequest(
            // Controller:
            'general',
            // Action:
            'get-panel',
            // Data:
            {
                name: 'camera/edit',
                params: {
                    'id': id
                }
            },
            // Print success alert:
            false,
            // Print error alert:
            true
        ).then(function () {
            // Get the #camera-edit-form-container from jsonValue.message
            content = $(jsonValue.message).find('#camera-edit-form-container').html();

            // Replace the content
            $('#camera-edit-form-container').html(content);
        });
    }, 50);
}