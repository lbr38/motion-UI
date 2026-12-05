<section class="main-container margin-top-20 reloadable-container" container="cameras/list">
    <?php
    if ($cameraVisibleTotal > 0) : ?>
        <div id="live-grid-layout-btns" class="margin-bottom-20">
            <div>
                <div class="grid-icon-2 live-layout-btn pointer lowopacity" columns="2" title="<?= sprintf(__('Change grid layout to %d items per row'), 2) ?>">
                    <div></div><div></div>
                    <div></div><div></div>
                </div>
                <div class="grid-icon-3 live-layout-btn pointer lowopacity" columns="3" title="<?= sprintf(__('Change grid layout to %d items per row'), 3) ?>">
                    <div></div><div></div><div></div>
                    <div></div><div></div><div></div>
                    <div></div><div></div><div></div>
                </div>
                <div class="grid-icon-4 live-layout-btn pointer lowopacity" columns="4" title="<?= sprintf(__('Change grid layout to %d items per row'), 4) ?>">
                    <div></div><div></div><div></div><div></div>
                    <div></div><div></div><div></div><div></div>
                    <div></div><div></div><div></div><div></div>
                    <div></div><div></div><div></div><div></div>
                </div>
            </div>
        </div>
        <?php
    endif;

    // Administrators have the 'Add camera' button instead
    if ($cameraVisibleTotal == 0 and !IS_ADMIN) : ?>
        <div class="empty-state">
            <p class="empty-state-title"><?= __('No camera available') ?></p>
            <p class="note"><?= __('Your account does not have access to any camera. Please contact an administrator.') ?></p>
        </div>
        <?php
    endif ?>

    <div id="camera-grid-container">
        <?php
        $cameraConfigureDiv = '';

        /**
         *  Print cameras if there are
         */
        if ($cameraTotal > 0) :
            foreach ($camerasOrder as $cameraId) :
                /**
                 *  Check if current user is allowed to see this camera (only if not admin)
                 */
                if (!IS_ADMIN) {
                    // If the user has no camera access permissions, skip this camera
                    if (empty($permissions['cameras_access'])) {
                        continue;
                    }

                    // If the user has camera access permissions, but not for this camera, skip this camera
                    if (!in_array($cameraId, $permissions['cameras_access'])) {
                        continue;
                    }
                }

                /**
                 *  Get camera configuration
                 */
                $camera = $mycamera->getConfiguration($cameraId);

                /**
                 *  Get cameras raw params
                 */
                try {
                    $cameraRawParams = json_decode($camera['Configuration'], true, 512, JSON_THROW_ON_ERROR);
                } catch (JsonException $e) {
                    throw new Exception('Error: could not retrieve camera #' . $cameraId . ' configuration: ' . $e->getMessage());
                }

                /**
                 *  Get unseen events count
                 */
                $eventsCount = $mymotionEvent->getUnseenCount($cameraId);

                /**
                 *  Aspect ratio of the picture, to reserve its height when it is not displayed (stream disabled, loading or in error)
                 *  Width and height are inverted if the picture is rotated by 90 or 270 degrees
                 */
                $ratioWidth  = max(1, (int) $cameraRawParams['main-stream']['width']);
                $ratioHeight = max(1, (int) $cameraRawParams['main-stream']['height']);

                if (in_array($cameraRawParams['main-stream']['rotate'] ?? 0, [90, 270])) {
                    [$ratioWidth, $ratioHeight] = [$ratioHeight, $ratioWidth];
                } ?>

                <div class="camera-container" camera-id="<?= $cameraId ?>" style="--camera-columns: <?= (int) ($cameraRawParams['grid']['columns'] ?? 1) ?>; --camera-ratio: <?= $ratioWidth . ' / ' . $ratioHeight ?>">
                    <?php
                    // Handles to resize the camera in the grid
                    if (IS_ADMIN) : ?>
                        <div class="camera-resize-handle camera-resize-handle-left do-not-drag" camera-id="<?= $cameraId ?>" title="<?= __('Drag to resize') ?>"></div>
                        <div class="camera-resize-handle camera-resize-handle-right do-not-drag" camera-id="<?= $cameraId ?>" title="<?= __('Drag to resize') ?>"></div>
                        <?php
                    endif ?>

                    <div class="camera-output">
                        <div class="camera-image relative" camera-id="<?= $cameraId ?>" stream-technology="<?= $cameraRawParams['stream']['technology'] ?>" width="<?= $cameraRawParams['main-stream']['width'] ?>" height="<?= $cameraRawParams['main-stream']['height'] ?>">
                            <?php
                            if ($cameraRawParams['stream']['enable'] == 'true') {
                                $videoAttribute = '';
                                $unavailableClass = 'hide';
                                $loadingClass = 'flex';
                            } else {
                                $videoAttribute = 'disabled';
                                $unavailableClass = 'flex';
                                $loadingClass = 'hide';
                            } ?>

                            <div class="camera-disabled <?= $unavailableClass ?>" camera-id="<?= $cameraId ?>">
                                <img src="/assets/icons/videocam-off.svg" class="icon-np mediumopacity-cst" title="<?= __('Stream disabled') ?>" />
                                <p class="note"><?= __('Stream disabled') ?></p>
                            </div>

                            <div class="camera-loading <?= $loadingClass ?>" camera-id="<?= $cameraId ?>">
                                <img src="/assets/icons/loading.svg" class="icon-np" title="<?= __('Connecting...') ?>" />
                                <p class="note"><?= __('Connecting...') ?></p>
                            </div>

                            <div class="camera-error hide" camera-id="<?= $cameraId ?>">
                                <img src="/assets/icons/videocam-error.svg" class="icon-np" title="<?= __('Stream error') ?>" />
                                <p class="note margin-left-20 margin-right-20"><?= __('Stream error') ?></p>
                            </div>

                            <!-- Camera stream -->
                            <div class="video-container hide" camera-id="<?= $cameraId ?>">
                                <video camera-id="<?= $cameraId ?>" autoplay playsinline muted poster="/assets/images/motionui-video-poster.png" <?= $videoAttribute ?>></video>
                            </div>

                            <!-- Camera top buttons and controls -->
                            <div class="camera-controls-container hide justify-end" camera-id="<?= $cameraId ?>">
                                <div class="flex align-item-center justify-end column-gap-10">
                                    <?php
                                    if ($cameraRawParams['timelapse']['enable'] == 'true') : ?>
                                        <span class="round-btn-tr timelapse-camera-btn" camera-id="<?= $cameraId ?>" title="<?= __('Camera timelapse') ?>">
                                            <img src="/assets/icons/picture.svg" />
                                        </span>
                                        <?php
                                    endif;

                                    if ($cameraRawParams['onvif']['enable'] == 'true' and isset($cameraRawParams['onvif']['url'])) : ?>
                                        <span class="round-btn-tr display-ptz-btns <?php echo ($cameraRawParams['stream']['enable'] == 'false') ? 'hide' : '' ?>" camera-id="<?= $cameraId ?>" title="<?= __('Move camera') ?>">
                                            <img src="/assets/icons/move.svg" />
                                        </span>
                                        <?php
                                    endif;

                                    if (str_contains($cameraRawParams['main-stream']['device'], 'rtsp://') and $cameraRawParams['stream']['technology'] != 'mjpeg') : ?>
                                        <span class="round-btn-tr audio-btn <?php echo ($cameraRawParams['stream']['enable'] == 'false') ? 'hide' : '' ?>" camera-id="<?= $cameraId ?>" title="<?= __('Mute/Unmute') ?>">
                                            <img src="/assets/icons/volume-off.svg" class="icon" />
                                        </span>
                                        <?php
                                    endif;

                                    if (IS_ADMIN) :
                                        if ($cameraRawParams['stream']['enable'] == 'true') : ?>
                                            <span class="round-btn-tr disable-camera-stream-btn" camera-id="<?= $cameraId ?>" title="<?= __('Disable stream') ?>">
                                                <img src="/assets/icons/videocam.svg" />
                                            </span>
                                            <?php
                                        endif;
                                        if ($cameraRawParams['stream']['enable'] == 'false') : ?>
                                            <span class="round-btn-tr enable-camera-stream-btn" camera-id="<?= $cameraId ?>" title="<?= __('Enable stream') ?>">
                                                <img src="/assets/icons/videocam-off.svg" />
                                            </span>
                                            <?php
                                        endif;
                                    endif ?>

                                    <span class="round-btn-tr fullscreen-btn" camera-id="<?= $cameraId ?>" title="<?= __('Fullscreen') ?>">
                                        <img src="/assets/icons/fullscreen.svg" class="icon" />
                                    </span>

                                    <span class="round-btn-tr fullscreen-close-btn hide" camera-id="<?= $cameraId ?>" title="<?= __('Close fullscreen') ?>">
                                        <img src="/assets/icons/close.svg" class="icon" />
                                    </span>
                                </div>
                            </div>

                            <!-- PTZ buttons -->
                            <div class="camera-ptz-btn-container do-not-drag hide" camera-id="<?= $cameraId ?>">
                                <!-- PTZ Continuous move buttons -->
                                <div class="camera-ptz-pad">
                                    <img src="/assets/icons/top.svg" class="camera-ptz-btn" title="<?= __('Move to the top') ?>" camera-id="<?= $cameraId ?>" direction="up" move-type="continuous" />
                                    <img src="/assets/icons/left.svg" class="camera-ptz-btn" title="<?= __('Move to the left') ?>" camera-id="<?= $cameraId ?>" direction="left" move-type="continuous" />
                                    <img src="/assets/icons/stop.svg" class="camera-ptz-stop-btn" title="<?= __('Stop movement') ?>" camera-id="<?= $cameraId ?>" />
                                    <img src="/assets/icons/right.svg" class="camera-ptz-btn" title="<?= __('Move to the right') ?>" camera-id="<?= $cameraId ?>" direction="right" move-type="continuous" />
                                    <img src="/assets/icons/bottom.svg" class="camera-ptz-btn" title="<?= __('Move to the bottom') ?>" camera-id="<?= $cameraId ?>" direction="down" move-type="continuous" />
                                </div>

                                <!-- PTZ move speed slider -->
                                <div class="camera-ptz-speed">
                                    <p><?= __('Speed') ?></p>
                                    <input type="range" class="camera-ptz-move-speed" min="0.1" max="1" step="0.1" value="0.5" camera-id="<?= $cameraId ?>" />
                                </div>

                                <!-- PTZ Discontinuous move buttons -->
                                <div class="camera-ptz-pad">
                                    <img src="/assets/icons/up.svg" class="camera-ptz-btn" title="<?= __('Move up') ?>" camera-id="<?= $cameraId ?>" direction="up" move-type="discontinuous" />
                                    <img src="/assets/icons/previous.svg" class="camera-ptz-btn" title="<?= __('Move left') ?>" camera-id="<?= $cameraId ?>" direction="left" move-type="discontinuous" />
                                    <img src="/assets/icons/next.svg" class="camera-ptz-btn" title="<?= __('Move right') ?>" camera-id="<?= $cameraId ?>" direction="right" move-type="discontinuous" />
                                    <img src="/assets/icons/down.svg" class="camera-ptz-btn" title="<?= __('Move down') ?>" camera-id="<?= $cameraId ?>" direction="down" move-type="discontinuous" />
                                </div>
                            </div>

                            <!-- Left and right text / timestamp -->
                            <div class="camera-image-texts">
                                <?php
                                foreach (['left', 'right'] as $side) : ?>
                                    <div class="camera-image-text camera-image-text-<?= $side ?>">
                                        <?php
                                        if ($cameraRawParams['main-stream']['text-' . $side] != '') {
                                            echo '<p><b>' . $cameraRawParams['main-stream']['text-' . $side] . '</b></p>';
                                        }

                                        // Print timestamp if enabled
                                        if ($cameraRawParams['main-stream']['timestamp-' . $side] == 'true') {
                                            echo '<p class="camera-image-timestamp"></p>';
                                        } ?>
                                    </div>
                                    <?php
                                endforeach ?>
                            </div>
                        </div>
                    </div>

                    <div class="camera-btn-div flex">
                        <div class="flex justify-space-between align-item-center column-gap-20">
                            <div class="flex flex-direction-column row-gap-2">
                                <p class="camera-title font-size-13 uppercase">
                                    <b><?= $cameraRawParams['name'] ?></b>
                                    <?php
                                    // Motion detection is not available for a remote image
                                    if ($motionRunning and $cameraRawParams['motion-detection']['enable'] == 'true' and $cameraRawParams['stream']['technology'] != 'image') {
                                        echo '<span class="camera-motion-label" title="' . __('Motion detection is enabled') . '">' . __('Detection') . '</span>';
                                    } ?>
                                </p>
                                <p class="font-size-13">
                                    <?php
                                    $type = __('Unknown');
                                    $width = $cameraRawParams['main-stream']['width'];
                                    $height = $cameraRawParams['main-stream']['height'];
                                    $resolution = $width . 'x' . $height;

                                    if (str_contains($cameraRawParams['main-stream']['device'], 'rtsp://')) {
                                        $type = 'RTSP';
                                    }
                                    if (str_contains($cameraRawParams['main-stream']['device'], 'http://') or str_contains($cameraRawParams['main-stream']['device'], 'https://')) {
                                        $type = 'HTTP';
                                    }
                                    if (str_contains($cameraRawParams['main-stream']['device'], 'mjpeg://')) {
                                        $type = 'MJPEG';
                                    }
                                    if (str_contains($cameraRawParams['main-stream']['device'], '/dev/video')) {
                                        $type = __('Local device');
                                    }
                                    if ($cameraRawParams['stream']['technology'] == 'image') {
                                        $type = 'Skaping';
                                    }

                                    if ($resolution == '1280x720') {
                                        $resolution = '720p';
                                    } else if ($resolution == '1920x1080') {
                                        $resolution = '1080p';
                                    } else if ($resolution == '2560x1440') {
                                        $resolution = '1440p';
                                    } else if ($resolution == '3840x2160') {
                                        $resolution = '2160p';
                                    } else if ($resolution == '7680x4320') {
                                        $resolution = '4320p';
                                    }

                                    // The gray color is not set on the whole paragraph, it would also apply to the link to the new events
                                    echo '<span class="mediumopacity-cst font-size-13">' . $type . ' ● ' . $resolution;

                                    // Date of the picture, filled when the picture is displayed (see js/classes/Camera/ImageConnect.js)
                                    if ($cameraRawParams['stream']['technology'] == 'image') {
                                        echo '<span class="camera-picture-date font-size-13" camera-id="' . $cameraId . '" title="' . __('Date the picture was taken') . '"></span>';
                                    }

                                    echo '</span>';

                                    if ($eventsCount > 0) {
                                        $eventsCount = sprintf(_n('%d new event', '%d new events', $eventsCount), $eventsCount);

                                        echo '<span class="mediumopacity-cst font-size-13"> ● </span><a href="/events" class="font-size-13 greentext">' . $eventsCount . '</a>';
                                    } ?>
                                </p>
                            </div>

                            <div>
                                <?php
                                if (IS_ADMIN) : ?>
                                    <span class="round-btn-tr configure-camera-btn" camera-id="<?= $cameraId ?>" title="<?= __('Camera settings') ?>">
                                        <img src="/assets/icons/cog.svg" />
                                    </span>
                                    <?php
                                endif ?>
                            </div>
                        </div>
                    </div>
                </div>
                <?php
            endforeach;
        endif ?>

        <?php
        if (IS_ADMIN) : ?>
            <div class="add-camera-container pointer get-panel-btn" panel="camera/add" title="<?= __('Add camera') ?>">
                <img src="/assets/icons/plus.svg" />
                <p class="font-size-18 margin-top-20"><?= __('Add camera') ?></p>
            </div>
            <?php
        endif ?>
    </div>

    <?php
    // Only administrators can save the order of the cameras
    if (IS_ADMIN) : ?>
        <script>
            $(document).ready(function () {
                mycamera.sort('camera-grid-container');
            });
        </script>
        <?php
    endif ?>
</section>
