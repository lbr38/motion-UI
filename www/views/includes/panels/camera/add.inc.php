<?php ob_start(); ?> 

<form id="new-camera-form" autocomplete="off">
    <h6 class="required"><?= __('NAME') ?></h6>
    <p class="note"><?= __('Example: Outside camera') ?></p>
    <input type="text" class="form-param" param-name="name" />

    <h6 class="required"><?= __('CAMERA MAIN STREAM') ?></h6>
    <p class="note"><?= __('Device path like /dev/video0 or URL like http://... or rtsp://... are supported.') ?></p>
    <p class="note"><?= __('Skaping webcams are supported (the latest picture is displayed).') ?></p>
    <input type="text" class="form-param" param-name="main-stream-device" />

    <!-- Not relevant for a remote image: hidden if the URL is the one of a Skaping webcam (see js/events/camera/edit.js) -->
    <div class="video-stream-params">
        <h6 class="required"><?= __('RESOLUTION') ?></h6>
        <p class="note"><?= __('The selected resolution must match the resolution of the camera.') ?></p>
        <?php
        $resolutionStream = 'main';
        $resolution = '640x360';
        include(ROOT . '/views/includes/camera/edit/resolution-select.inc.php'); ?>

        <h6><?= __('FRAME RATE') ?></h6>
        <p class="note"><?= __('The specified frame rate must match the frame rate of the camera.') ?></p>
        <input type="number" class="form-param" param-name="main-stream-framerate" value="25" min="2" />

        <h6><?= __('AUTHENTICATION') ?></h6>
        <p class="note"><?= __('If the camera requires authentication (to access the video stream or ONVIF service).') ?></p>
        <label class="onoff-switch-label">
            <input class="onoff-switch-input basic-auth-switch" type="checkbox">
            <span class="onoff-switch-slider"></span>
        </label>
    
        <div class="basic-auth-fields hide">
            <h6><?= __('USERNAME') ?></h6>
            <input type="text" class="form-param" param-name="username" />

            <h6><?= __('PASSWORD') ?></h6>
            <input type="password" class="form-param" param-name="password" />
        </div>

        <h6><?= __('MOTION DETECTION') ?></h6>
        <p class="note"><?= __('Enable motion detection for this camera.') ?></p>
        <label class="onoff-switch-label">
            <input type="checkbox" class="onoff-switch-input form-param" param-name="motion-detection-enable" checked>
            <span class="onoff-switch-slider"></span>
        </label>
    </div>

    <br><br>
    <button type="submit" class="btn-small-green"><?= __('Add') ?></button>
</form>

<script>
    convertResolutionSelect('#new-camera-form select[param-name="main-stream-resolution"]');
</script>

<?php
$content = ob_get_clean();
$slidePanelName = 'camera/add';
$slidePanelTitle = __('NEW CAMERA');

include(ROOT . '/views/includes/slide-panel.inc.php');