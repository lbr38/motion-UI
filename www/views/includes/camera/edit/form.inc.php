<div class="flex align-item-center justify-space-between">
    <div>
        <h6 class="margin-top-0">ID</h6>
        <p>#<?= $cameraId ?></p>
    </div>
</div>

<form id="edit-global-settings-form" camera-id="<?= $cameraId ?>" autocomplete="off">
    <h6 class="required"><?= __('NAME') ?></h6>
    <input type="text" class="form-param" param-name="name" value="<?= $cameraRawParams['name'] ?>" />

    <h6 class="required"><?= __('CAMERA MAIN STREAM') ?></h6>
    <p class="note"><?= __('Device path like /dev/video0 or URL like http://... or rtsp://... are supported.') ?></p>
    <p class="note"><?= __('The page of a Skaping webcam is also supported (e.g. https://www.skaping.com/grenoble/bastille): its latest picture is displayed, as there is no video stream.') ?></p>
    <input type="text" class="form-param" param-name="main-stream-device" value="<?= $cameraRawParams['main-stream']['device'] ?>" placeholder="<?= __('e.g. /dev/video0 or http(s)://... or rtsp://...') ?>" />

    <!-- Not relevant for a remote image: hidden if the URL is the one of a Skaping webcam (see js/events/camera/edit.js) -->
    <div class="video-stream-params <?= $videoStreamParamsClass ?>">
        <h6 class="required"><?= __('RESOLUTION') ?></h6>
        <p class="note"><?= __('The selected resolution must match the resolution of the camera.') ?></p>
        <div class="flex align-item-center column-gap-10">
            <select class="form-param" param-name="main-stream-resolution">
                <!-- 16/9 -->
                <option disabled><?= __('16/9 resolutions:') ?></option>
                <option value="640x360" <?php echo ($cameraRawParams['main-stream']['width'] . 'x' . $cameraRawParams['main-stream']['height'] == '640x360') ? 'selected' : ''; ?>>640x360 (360p)</option>
                <option value="854x480" <?php echo ($cameraRawParams['main-stream']['width'] . 'x' . $cameraRawParams['main-stream']['height'] == '854x480') ? 'selected' : ''; ?>>854x480 (480p)</option>
                <option value="960x540" <?php echo ($cameraRawParams['main-stream']['width'] . 'x' . $cameraRawParams['main-stream']['height'] == '960x540') ? 'selected' : ''; ?>>960x540 (540p)</option>
                <option value="1024x576" <?php echo ($cameraRawParams['main-stream']['width'] . 'x' . $cameraRawParams['main-stream']['height'] == '1024x576') ? 'selected' : ''; ?>>1024x576 (576p)</option>
                <option value="1280x720" <?php echo ($cameraRawParams['main-stream']['width'] . 'x' . $cameraRawParams['main-stream']['height'] == '1280x720') ? 'selected' : ''; ?>>1280x720 (720p)</option>
                <option value="1920x1080" <?php echo ($cameraRawParams['main-stream']['width'] . 'x' . $cameraRawParams['main-stream']['height'] == '1920x1080') ? 'selected' : ''; ?>>1920x1080 (1080p)</option>
                <option value="2560x1440" <?php echo ($cameraRawParams['main-stream']['width'] . 'x' . $cameraRawParams['main-stream']['height'] == '2560x1440') ? 'selected' : ''; ?>>2560x1440 (1440p)</option>
                <option value="3840x2160" <?php echo ($cameraRawParams['main-stream']['width'] . 'x' . $cameraRawParams['main-stream']['height'] == '3840x2160') ? 'selected' : ''; ?>>3840x2160 (2160p)</option>
                <option value="5120x2880" <?php echo ($cameraRawParams['main-stream']['width'] . 'x' . $cameraRawParams['main-stream']['height'] == '5120x2880') ? 'selected' : ''; ?>>5120x2880 (2880p)</option>
                <option value="7680x4320" <?php echo ($cameraRawParams['main-stream']['width'] . 'x' . $cameraRawParams['main-stream']['height'] == '7680x4320') ? 'selected' : ''; ?>>7680x4320 (4320p)</option>
                <!-- 4/3 -->
                <option disabled><?= __('4/3 resolutions:') ?></option>
                <option value="640x480" <?php echo ($cameraRawParams['main-stream']['width'] . 'x' . $cameraRawParams['main-stream']['height'] == '640x480') ? 'selected' : ''; ?>>640x480</option>
                <option value="800x600" <?php echo ($cameraRawParams['main-stream']['width'] . 'x' . $cameraRawParams['main-stream']['height'] == '800x600') ? 'selected' : ''; ?>>800x600</option>
                <option value="960x720" <?php echo ($cameraRawParams['main-stream']['width'] . 'x' . $cameraRawParams['main-stream']['height'] == '960x720') ? 'selected' : ''; ?>>960x720</option>
                <option value="1024x768" <?php echo ($cameraRawParams['main-stream']['width'] . 'x' . $cameraRawParams['main-stream']['height'] == '1024x768') ? 'selected' : ''; ?>>1024x768</option>
                <option value="1152x864" <?php echo ($cameraRawParams['main-stream']['width'] . 'x' . $cameraRawParams['main-stream']['height'] == '1152x864') ? 'selected' : ''; ?>>1152x864</option>
                <option value="1280x960" <?php echo ($cameraRawParams['main-stream']['width'] . 'x' . $cameraRawParams['main-stream']['height'] == '1280x960') ? 'selected' : ''; ?>>1280x960</option>
                <option value="1400x1050" <?php echo ($cameraRawParams['main-stream']['width'] . 'x' . $cameraRawParams['main-stream']['height'] == '1400x1050') ? 'selected' : ''; ?>>1400x1050</option>
                <option value="1440x1080" <?php echo ($cameraRawParams['main-stream']['width'] . 'x' . $cameraRawParams['main-stream']['height'] == '1440x1080') ? 'selected' : ''; ?>>1440x1080</option>
                <option value="1600x1200" <?php echo ($cameraRawParams['main-stream']['width'] . 'x' . $cameraRawParams['main-stream']['height'] == '1600x1200') ? 'selected' : ''; ?>>1600x1200</option>
                <option value="1856x1392" <?php echo ($cameraRawParams['main-stream']['width'] . 'x' . $cameraRawParams['main-stream']['height'] == '1856x1392') ? 'selected' : ''; ?>>1856x1392</option>
                <option value="1920x1440" <?php echo ($cameraRawParams['main-stream']['width'] . 'x' . $cameraRawParams['main-stream']['height'] == '1920x1440') ? 'selected' : ''; ?>>1920x1440</option>
                <option value="2048x1536" <?php echo ($cameraRawParams['main-stream']['width'] . 'x' . $cameraRawParams['main-stream']['height'] == '2048x1536') ? 'selected' : ''; ?>>2048x1536</option>
            </select>
            <img src="/assets/icons/loading.svg" class="icon-np main-stream-resolution-loading hide" />
        </div>

        <h6><?= __('FRAME RATE') ?></h6>
        <p class="note"><?= __('The specified frame rate must match the frame rate of the camera.') ?></p>
        <div class="flex align-item-center column-gap-10">
            <input type="number" class="form-param" param-name="main-stream-framerate" value="<?= $cameraRawParams['main-stream']['framerate'] ?>" min="2" />
            <img src="/assets/icons/loading.svg" class="icon-np main-stream-framerate-loading hide" />
        </div>

        <h6><?= __('ROTATE') ?></h6>
        <p class="note"><?= __('Set to 0 to disable rotation. Warning: rotating the camera feed is a CPU intensive operation.') ?></p>
        <select class="form-param" param-name="main-stream-rotate">
            <option value="0" <?php echo $cameraRawParams['main-stream']['rotate'] == "0" ? 'selected' : '' ?>>0</option>
            <option value="90" <?php echo $cameraRawParams['main-stream']['rotate'] == "90" ? 'selected' : '' ?>>90</option>
            <option value="180" <?php echo $cameraRawParams['main-stream']['rotate'] == "180" ? 'selected' : '' ?>>180</option>
            <option value="270" <?php echo $cameraRawParams['main-stream']['rotate'] == "270" ? 'selected' : '' ?>>270</option>
        </select>
    </div>

    <h6><?= __('TEXT LEFT') ?></h6>
    <p class="note"><?= __('Text to display on the left side of the camera feed.') ?></p>
    <input type="text" class="form-param" param-name="main-stream-text-left" value="<?= $cameraRawParams['main-stream']['text-left'] ?>" />

    <h6><?= __('TEXT RIGHT') ?></h6>
    <p class="note"><?= __('Text to display on the right side of the camera feed.') ?></p>
    <input type="text" class="form-param" param-name="main-stream-text-right" value="<?= $cameraRawParams['main-stream']['text-right'] ?>" />  
    
    <h6><?= __('TIMESTAMP LEFT') ?></h6>
    <p class="note"><?= __('Display timestamp on the left side of the camera feed.') ?></p>
    <label class="onoff-switch-label">
        <input type="checkbox" class="onoff-switch-input form-param" param-name="main-stream-timestamp-left" <?php echo $cameraRawParams['main-stream']['timestamp-left'] == "true" ? 'checked' : '' ?>>
        <span class="onoff-switch-slider"></span>
    </label>

    <h6><?= __('TIMESTAMP RIGHT') ?></h6>
    <p class="note"><?= __('Display timestamp on the right side of the camera feed.') ?></p>
    <label class="onoff-switch-label">
        <input type="checkbox" class="onoff-switch-input form-param" param-name="main-stream-timestamp-right" <?php echo $cameraRawParams['main-stream']['timestamp-right'] == "true" ? 'checked' : '' ?>>
        <span class="onoff-switch-slider"></span>
    </label>

    <hr class="margin-top-20 margin-bottom-20">

    <!-- Not relevant for a remote image either -->
    <div class="video-stream-params <?= $videoStreamParamsClass ?>">
        <h6><?= __('CAMERA SECONDARY STREAM') ?></h6>
        <p class="note"><?= __('If the camera supports multiple streams and provides a secondary stream with a lower resolution, you can add it here.<br>This secondary stream will be used for the motion detection.<br>Device URL like http://... or rtsp://... are supported.') ?></p>
        <input type="text" class="form-param" param-name="secondary-stream-device" value="<?= $cameraRawParams['secondary-stream']['device'] ?>" placeholder="<?= __('e.g. http(s)://... or rtsp://...') ?>" />

        <h6><?= __('SECONDARY STREAM RESOLUTION') ?></h6>
        <p class="note"><?= __('The selected resolution must match the resolution of the secondary stream of the camera.') ?></p>
        <div class="flex align-item-center column-gap-10">
            <select class="form-param" param-name="secondary-stream-resolution">
                <!-- 16/9 -->
                <option disabled>16/9</option>
                <option value="640x360" <?php echo ($cameraRawParams['secondary-stream']['width'] . 'x' . $cameraRawParams['secondary-stream']['height'] == '640x360') ? 'selected' : ''; ?>>640x360 (360p)</option>
                <option value="854x480" <?php echo ($cameraRawParams['secondary-stream']['width'] . 'x' . $cameraRawParams['secondary-stream']['height'] == '854x480') ? 'selected' : ''; ?>>854x480 (480p)</option>
                <option value="960x540" <?php echo ($cameraRawParams['secondary-stream']['width'] . 'x' . $cameraRawParams['secondary-stream']['height'] == '960x540') ? 'selected' : ''; ?>>960x540 (540p)</option>
                <option value="1024x576" <?php echo ($cameraRawParams['secondary-stream']['width'] . 'x' . $cameraRawParams['secondary-stream']['height'] == '1024x576') ? 'selected' : ''; ?>>1024x576 (576p)</option>
                <option value="1280x720" <?php echo ($cameraRawParams['secondary-stream']['width'] . 'x' . $cameraRawParams['secondary-stream']['height'] == '1280x720') ? 'selected' : ''; ?>>1280x720 (720p)</option>
                <option value="1920x1080" <?php echo ($cameraRawParams['secondary-stream']['width'] . 'x' . $cameraRawParams['secondary-stream']['height'] == '1920x1080') ? 'selected' : ''; ?>>1920x1080 (1080p)</option>
                <option value="2560x1440" <?php echo ($cameraRawParams['secondary-stream']['width'] . 'x' . $cameraRawParams['secondary-stream']['height'] == '2560x1440') ? 'selected' : ''; ?>>2560x1440 (1440p)</option>
                <option value="3840x2160" <?php echo ($cameraRawParams['secondary-stream']['width'] . 'x' . $cameraRawParams['secondary-stream']['height'] == '3840x2160') ? 'selected' : ''; ?>>3840x2160 (2160p)</option>
                <option value="5120x2880" <?php echo ($cameraRawParams['secondary-stream']['width'] . 'x' . $cameraRawParams['secondary-stream']['height'] == '5120x2880') ? 'selected' : ''; ?>>5120x2880 (2880p)</option>
                <option value="7680x4320" <?php echo ($cameraRawParams['secondary-stream']['width'] . 'x' . $cameraRawParams['secondary-stream']['height'] == '7680x4320') ? 'selected' : ''; ?>>7680x4320 (4320p)</option>
                <!-- 4/3 -->
                <option disabled>4/3</option>
                <option value="640x480" <?php echo ($cameraRawParams['secondary-stream']['width'] . 'x' . $cameraRawParams['secondary-stream']['height'] == '640x480') ? 'selected' : ''; ?>>640x480</option>
                <option value="800x600" <?php echo ($cameraRawParams['secondary-stream']['width'] . 'x' . $cameraRawParams['secondary-stream']['height'] == '800x600') ? 'selected' : ''; ?>>800x600</option>
                <option value="960x720" <?php echo ($cameraRawParams['secondary-stream']['width'] . 'x' . $cameraRawParams['secondary-stream']['height'] == '960x720') ? 'selected' : ''; ?>>960x720</option>
                <option value="1024x768" <?php echo ($cameraRawParams['secondary-stream']['width'] . 'x' . $cameraRawParams['secondary-stream']['height'] == '1024x768') ? 'selected' : ''; ?>>1024x768</option>
                <option value="1152x864" <?php echo ($cameraRawParams['secondary-stream']['width'] . 'x' . $cameraRawParams['secondary-stream']['height'] == '1152x864') ? 'selected' : ''; ?>>1152x864</option>
                <option value="1280x960" <?php echo ($cameraRawParams['secondary-stream']['width'] . 'x' . $cameraRawParams['secondary-stream']['height'] == '1280x960') ? 'selected' : ''; ?>>1280x960</option>
                <option value="1400x1050" <?php echo ($cameraRawParams['secondary-stream']['width'] . 'x' . $cameraRawParams['secondary-stream']['height'] == '1400x1050') ? 'selected' : ''; ?>>1400x1050</option>
                <option value="1440x1080" <?php echo ($cameraRawParams['secondary-stream']['width'] . 'x' . $cameraRawParams['secondary-stream']['height'] == '1440x1080') ? 'selected' : ''; ?>>1440x1080</option>
                <option value="1600x1200" <?php echo ($cameraRawParams['secondary-stream']['width'] . 'x' . $cameraRawParams['secondary-stream']['height'] == '1600x1200') ? 'selected' : ''; ?>>1600x1200</option>
                <option value="1856x1392" <?php echo ($cameraRawParams['secondary-stream']['width'] . 'x' . $cameraRawParams['secondary-stream']['height'] == '1856x1392') ? 'selected' : ''; ?>>1856x1392</option>
                <option value="1920x1440" <?php echo ($cameraRawParams['secondary-stream']['width'] . 'x' . $cameraRawParams['secondary-stream']['height'] == '1920x1440') ? 'selected' : ''; ?>>1920x1440</option>
                <option value="2048x1536" <?php echo ($cameraRawParams['secondary-stream']['width'] . 'x' . $cameraRawParams['secondary-stream']['height'] == '2048x1536') ? 'selected' : ''; ?>>2048x1536</option>
            </select>
            <img src="/assets/icons/loading.svg" class="icon-np secondary-stream-resolution-loading hide" />
        </div>

        <h6><?= __('SECONDARY STREAM FRAME RATE') ?></h6>
        <p class="note"><?= __('The specified frame rate must match the frame rate of the secondary stream of the camera.') ?></p>
        <div class="flex align-item-center column-gap-10">
            <input type="number" class="form-param" param-name="secondary-stream-framerate" value="<?= $cameraRawParams['secondary-stream']['framerate'] ?>" min="2" />
            <img src="/assets/icons/loading.svg" class="icon-np secondary-stream-framerate-loading hide" />
        </div>

        <hr class="margin-top-20 margin-bottom-20">

        <h6><?= __('AUTHENTICATION') ?></h6>
        <p class="note"><?= __('If the camera requires authentication (to access the video stream or ONVIF service).') ?></p>
        <label class="onoff-switch-label">
            <input class="onoff-switch-input basic-auth-switch" type="checkbox" <?php echo (!empty($cameraRawParams['authentication']['username']) || !empty($cameraRawParams['authentication']['password'])) ? 'checked' : ''; ?>>
            <span class="onoff-switch-slider"></span>
        </label>

        <div class="basic-auth-fields <?php echo (empty($cameraRawParams['authentication']['username']) && empty($cameraRawParams['authentication']['password'])) ? 'hide' : ''; ?>">
            <h6><?= __('USERNAME') ?></h6>
            <input type="text" class="form-param" param-name="username" value="<?= $cameraRawParams['authentication']['username'] ?>" />

            <h6><?= __('PASSWORD') ?></h6>
            <input type="password" class="form-param" param-name="password" value="<?= $cameraRawParams['authentication']['password'] ?>" />
        </div>

        <hr class="margin-top-20 margin-bottom-20">

        <h6><?= __('ENABLE ONVIF') ?></h6>
        <p class="note"><?= __('If camera supports ONVIF protocol. This will allow you to move the camera using the PTZ controls.') ?></p>
        <label class="onoff-switch-label">
            <input type="checkbox" class="onoff-switch-input form-param" param-name="onvif-enable" <?php echo ($cameraRawParams['onvif']['enable'] == 'true') ? 'checked' : ''; ?> >
            <span class="onoff-switch-slider"></span>
        </label>

        <div id="onvif-fields" class="<?= $onvifFieldsClass ?>">
            <h6><?= __('ONVIF PORT') ?></h6>
            <p class="note"><?= __('Port number of the ONVIF service. Default is 80.') ?></p>
            <input type="number" class="form-param" param-name="onvif-port" value="<?= $cameraRawParams['onvif']['port'] ?>" />

            <!-- <h6>ONVIF URI</h6>
            <input type="text" class="form-param" param-name="onvif-uri" value="<?= $cameraRawParams['onvif']['uri'] ?>" placeholder="e.g. /onvif/device_service" /> -->

            <?php
            if (!empty($cameraRawParams['onvif']['url'])) {
                echo '<p class="note">' . __('Target URL:') . ' ' . $cameraRawParams['onvif']['url'] . '</p>';
            } ?>
        </div>

        <hr class="margin-top-20 margin-bottom-20">

        <h6><?= __('MOTION DETECTION') ?></h6>
        <p class="note"><?= __('Enable motion detection for this camera.') ?></p>
        <label class="onoff-switch-label">
            <input type="checkbox" class="onoff-switch-input form-param" param-name="motion-detection-enable" <?php echo $motionDetection['enable'] == "true" ? 'checked' : '' ?>>
            <span class="onoff-switch-slider"></span>
        </label>

        <h6><?= __('CONFIGURE MOTION DETECTION') ?></h6>
        <p class="note"><?= __('Configure motion detection for this camera.') ?></p>
        <button type="button" class="btn-medium-tr get-motion-config-form-btn margin-top-5" camera-id="<?= $cameraId ?>"><?= __('Configure') ?></button>

        <h6><?= __('EVENTS MEDIAS RETENTION') ?></h6>
        <p class="note"><?= __('Number of days to keep event pictures & videos before automatic deletion.') ?></p>
        <input type="number" class="form-param" param-name="motion-detection-retention" value="<?= $motionDetection['retention'] ?>" min="1" max="99999" />

        <hr class="margin-top-20 margin-bottom-20">

        <h6><?= __('STREAM TECHNOLOGY') ?></h6>
        <p class="note"><?= __('MSE should work without any additional configuration.<br>WebRTC is more efficient and offer less latency but may not work in some cases.<br>MJPEG should be used with http:// cameras.') ?></p>

        <select class="form-param" param-name="stream-technology">
            <option value="mse" <?php echo ($cameraRawParams['stream']['technology'] === 'mse') ? 'selected' : '' ?>>MSE</option>
            <option value="webrtc" <?php echo ($cameraRawParams['stream']['technology'] === 'webrtc') ? 'selected' : '' ?>>WebRTC</option>
            <option value="mjpeg" <?php echo ($cameraRawParams['stream']['technology'] === 'mjpeg') ? 'selected' : '' ?>>MJPEG</option>
        </select>

        <hr class="margin-top-20 margin-bottom-20">
    </div>

    <h6><?= __('ENABLE TIMELAPSE') ?></h6>
    <p class="note"><?= __('Enable timelapse for this camera.') ?></p>
    <label class="onoff-switch-label">
        <input type="checkbox" class="onoff-switch-input form-param" param-name="timelapse-enable" <?php echo $timelapse['enable'] == "true" ? 'checked' : '' ?>>
        <span class="onoff-switch-slider"></span>
    </label>

    <div id="timelapse-fields" class="<?= $timelapseFieldsClass ?>">
        <h6><?= __('INTERVAL') ?></h6>
        <p class="note"><?= __('Interval between each image capture.') ?></p>
        <select class="form-param" param-name="timelapse-interval">
            <?php
            foreach ($timelapseIntervals as $interval => $label) {
                echo '<option value="' . $interval . '" ' . ($timelapse['interval'] == $interval ? 'selected' : '') . '>' . $label . '</option>';
            } ?>
        </select>

        <h6><?= __('IMAGES RETENTION') ?></h6>
        <p class="note"><?= __('Number of days to keep timelapse images before automatic deletion.') ?></p>
        <input type="number" class="form-param" param-name="timelapse-retention" value="<?= $timelapse['retention'] ?>" min="1" max="99999" />

        <h6><?= __('CAPTURE PERIOD') ?></h6>
        <p class="note"><?= __('Capture images all day, or only during a time slot (e.g. to avoid dark images at night).') ?></p>
        <select class="form-param" param-name="timelapse-period">
            <option value="all-day" <?php echo $timelapse['period'] == 'all-day' ? 'selected' : '' ?>><?= __('All day') ?></option>
            <option value="time-slot" <?php echo $timelapse['period'] == 'time-slot' ? 'selected' : '' ?>><?= __('Time slot') ?></option>
        </select>

        <div id="timelapse-time-slot" class="margin-top-10 <?= $timelapseTimeSlotClass ?>">
            <div class="flex column-gap-15">
                <input type="time" class="form-param" param-name="timelapse-start" value="<?= $timelapse['start'] ?>" />
                <input type="time" class="form-param" param-name="timelapse-end" value="<?= $timelapse['end'] ?>" />
            </div>
            <div class="flex column-gap-15 justify-space-around">
                <p class="note"><?= _x('Start', 'time period') ?></p>
                <p class="note"><?= _x('End', 'time period') ?></p>
            </div>
            <p class="note"><?= __('If the end time is earlier than the start time, the capture continues until the next day.') ?></p>
            <?php // date_default_timezone_get() would return UTC when the container uses the time of the host (/etc/localtime) ?>
            <p class="note"><?= __('Actual timezone:') ?> <?= date('T') == 'UTC' ? 'UTC' : date('T') . ' (UTC' . date('P') . ')' ?></p>
        </div>
    </div>

    <hr class="margin-top-20 margin-bottom-20">

    <h6><?= __('ENABLE MONITORING') ?></h6>
    <p class="note"><?= __('Email alert will be sent if the camera goes offline.') ?></p>
    <label class="onoff-switch-label">
        <input type="checkbox" class="onoff-switch-input form-param" param-name="monitoring-enable" <?php echo $cameraRawParams['monitoring']['enable'] == "true" ? 'checked' : '' ?>>
        <span class="onoff-switch-slider"></span>
    </label>

    <div id="monitoring-fields" class="margin-top-15 <?= $monitoringFieldsClass ?>">
        <h6><?= __('RECIPIENTS') ?></h6>
        <p class="note"><?= __('Email addresses to receive the alert notifications (comma separated).') ?></p>
        <select class="form-param" param-name="monitoring-recipients" multiple>
            <?php
            // Current recipients
            foreach ($monitoringRecipients as $recipient) {
                echo '<option value="' . $recipient . '" selected>' . $recipient . '</option>';
            }
            // All users emails
            foreach ($usersEmails as $email) {
                if (!in_array($email, $monitoringRecipients)) {
                    echo '<option value="' . $email . '">' . $email . '</option>';
                }
            } ?>
        </select>

        <div id="monitoring-no-recipient" class="note-warning <?= empty($monitoringRecipients) ? '' : 'hide' ?>">
            <img src="/assets/icons/warning.svg" />
            <p><?= __('No email will be sent as long as there is no recipient.') ?></p>
        </div>
    </div>

    <br><br>
    <div class="flex column-gap-10">
        <button type="submit" class="btn-small-green"><?= __('Save') ?></button>
        <button type="button" class="btn-small-red delete-camera-btn" title="<?= __('Delete camera') ?>" camera-id="<?= $cameraId ?>"><?= __('Delete') ?></button>
    </div>
</form>

<br>
<br>

<script>
    myselect2.convert('select.form-param[param-name="monitoring-recipients"]', <?= json_encode(__('Select or specify recipients...')) ?>, true, false);
</script>
