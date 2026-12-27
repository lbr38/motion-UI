<?php
use Controllers\Utils\Convert; ?>

<div class="reloadable-table margin-top-20" table="<?= $table ?>" offset="<?= $reloadableTableOffset ?>" scroll-top>
    <?php
    if ($reloadableTableTotalItems == 0) : ?>
        <div class="empty-state">
            <p class="empty-state-title"><?= __('No events found for this date.') ?></p>

            <?php
            if (!empty($previousEventDate)) : ?>
                <div class="empty-state-actions">
                    <button type="button" class="event-previous-date-btn btn-fit-tr" event-date="<?= $previousEventDate ?>"><?= sprintf(__('Show previous events (%s)'), $previousEventDate) ?></button>
                </div>
                <?php
            endif ?>
        </div>
        <?php
    endif;

    if (!empty($reloadableTableTotalItems)) : ?>
        <div class="flex flex-wrap align-item-center column-gap-10 margin-bottom-15">
            <p class="event-date-title font-size-18"><b><?= $eventDateTitle ?></b></p>

            <p class="mediumopacity-cst hide-mobile">●</p>

            <p class="mediumopacity-cst">
                <?= sprintf(_n('%d event', '%d events', $reloadableTableTotalItems), $reloadableTableTotalItems) ?>
            </p>

            <p class="mediumopacity-cst">●</p>

            <div class="flex align-item-center column-gap-5" title="<?= __('Total media files') ?>">
                <p class="mediumopacity-cst"><?= $totalFilesCount ?></p>
                <img src="/assets/icons/medias.svg" class="mediumopacity-cst icon-np" title="<?= __('Total media files') ?>">
                <p id="event-date-total-size" class="mediumopacity-cst" event-date="<?= $eventDate ?>"><img src="/assets/icons/loading.svg" class="icon-np" /></p>
            </div>
        </div>

        <?php
        foreach ($reloadableTableContent as $item) :
            $eventId = $item['Id'];
            $eventStart = new DateTimeImmutable($item['Date_start'] . ' ' . $item['Time_start']);
            $cameraId = $item['Camera_id'];
            $motionEventId = $item['Motion_id_event'];
            $eventFiles = [];
            $deletedFilesCount = 0;

            // Check if a filter is set for cameras
            if (!empty($camerasFilter) and !in_array($cameraId, $camerasFilter)) {
                continue;
            }

            // Check if current user is allowed to see this camera (only if not admin)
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

            // Get camera name, the camera may have been deleted since
            $cameraName = $mycamera->getNameById($cameraId);

            if (empty($cameraName)) {
                $cameraName = sprintf(__('Camera #%s'), $cameraId);
            }

            // Get current event files by motion event id
            foreach ($mymotionEvent->getFilesByMotionEventId($motionEventId) as $file) {
                // Deleted files are not printed one by one, only their number is
                if (!file_exists($file['File'])) {
                    $deletedFilesCount++;
                    continue;
                }

                $file['Time'] = $mymotionEvent->getFileTime($file['File'], (int) $file['Duration']);
                $eventFiles[] = $file;
            }

            // Chronological order: a movie is only attached to the event once finished, after the pictures taken in the meantime
            usort($eventFiles, fn($a, $b) => [$a['Time'], $a['Id']] <=> [$b['Time'], $b['Id']]);

            // Set event as 'seen' now that it's displayed
            if ($item['Seen'] != 'true') {
                $mymotionEvent->seen($eventId);
            } ?>

            <div class="div-generic-blue event-container veil-on-reload <?= $item['Seen'] != 'true' ? 'new-event' : '' ?>" event-id="<?= $eventId ?>">
                <div class="event-metadata">
                    <p class="font-size-22" title="<?= __('Event start time') ?>"><?= $eventStart->format('H:i') ?></p>

                    <p class="event-camera-name uppercase font-size-13"><b><?= $cameraName ?></b></p>

                    <p class="new-event-label"><code class="bkg-green font-size-10"><?= __('New') ?></code></p>

                    <div class="event-details mediumopacity-cst">
                        <div class="flex align-item-center column-gap-5" title="<?= __('Event start and end time') ?>">
                            <?php
                            echo '<p>' . $eventStart->format('H:i:s') . '</p>';

                            // The end time is unknown if the event has been interrupted
                            if ($item['Status'] != 'done') {
                                echo '<p>→ ' . __('in progress') . '</p>';
                            } else if (!empty($item['Time_end'])) {
                                $eventEnd = new DateTimeImmutable($item['Date_end'] . ' ' . $item['Time_end']);
                                echo '<p>→ ' . $eventEnd->format('H:i:s') . '</p>';
                                echo '<p>(' . Convert::microtimeToHuman($eventEnd->getTimestamp() - $eventStart->getTimestamp()) . ')</p>';
                            } ?>
                        </div>

                        <p title="<?= htmlspecialchars(sprintf(__('Full event ID #%s'), $motionEventId)) ?>"><?= sprintf(__('Event #%s'), (int) $item['Motion_id_event_short']) ?></p>

                        <div class="flex align-item-center column-gap-5" title="<?= __('Total media files') ?>">
                            <p><?= count($eventFiles) ?></p>
                            <img src="/assets/icons/medias.svg" class="icon-medium" />
                        </div>
                    </div>

                    <?php
                    if (!empty($eventFiles)) : ?>
                        <input type="checkbox" class="select-all-media-checkbox" event-id="<?= $eventId ?>" title="<?= __('Select all media files') ?>" />
                        <?php
                    endif ?>
                </div>

                <div class="event-files">
                    <div class="event-camera">
                        <?php
                        foreach ($eventFiles as $file) :
                            $filePath = str_replace(CAPTURES_DIR . '/', '', $file['File']);
                            $fileUrl = '/media/' . implode('/', array_map('rawurlencode', explode('/', $filePath)));
                            $fileTime = date('H:i:s', $file['Time']);
                            $isMovie = preg_match('/\.(mp4|mkv|mov|webm)$/', $file['File']);

                            // Common resolutions are printed with their usual name
                            $resolution = $file['Width'] . 'x' . $file['Height'];
                            $resolution = [
                                '1280x720' => '720p',
                                '1920x1080' => '1080p',
                                '2560x1440' => '1440p',
                                '3840x2160' => '2160p',
                                '7680x4320' => '4320p'
                            ][$resolution] ?? $resolution;

                            $infos = $resolution . ($isMovie ? ' ● ' . $file['Fps'] . ' FPS' : '') . ' ● ' . $file['Size'];

                            if (!$isMovie) {
                                $thumbnail = $fileUrl;
                            } else if (file_exists($file['File'] . '.thumbnail.avif')) {
                                $thumbnail = $fileUrl . '.thumbnail.avif';
                            } else if (file_exists($file['File'] . '.thumbnail.jpg')) {
                                $thumbnail = $fileUrl . '.thumbnail.jpg';
                            } else {
                                $thumbnail = '';
                            } ?>

                            <div class="event-row" file-id="<?= $file['Id'] ?>" <?= (IS_ADMIN and is_writeable($file['File'])) ? 'deletable' : '' ?>>
                                <div class="event-media">
                                    <?php
                                    if (!is_readable($file['File'])) : ?>
                                        <div class="file-unavailable">
                                            <img src="/assets/icons/warning.svg" class="icon-np" />
                                            <p class="yellowtext font-size-12"><?= __('File is unreadable') ?></p>
                                        </div>
                                        <?php
                                    else : ?>
                                        <a href="<?= $fileUrl ?>"
                                            class="event-media-link <?= $file['Height'] > $file['Width'] ? 'event-media-portrait' : '' ?>"
                                            title="<?= $isMovie ? __('Play video') : __('Visualize picture') ?>"
                                            file-id="<?= $file['Id'] ?>"
                                            file-name="<?= htmlspecialchars($filePath) ?>"
                                            file-type="<?= $isMovie ? 'movie' : 'picture' ?>"
                                            camera="<?= $cameraName ?>"
                                            time="<?= $fileTime ?>"
                                            infos="<?= $infos . ($file['Changed_pixels'] > 0 ? ' ● ' . sprintf(__('%s changed pixels'), $file['Changed_pixels']) : '') ?>">
                                            <?php
                                            // Removed if it cannot be read: the thumbnail of a corrupted movie is empty
                                            if (!empty($thumbnail)) {
                                                echo '<img src="' . $thumbnail . '" class="event-media-thumbnail" loading="lazy" alt="" onerror="this.remove()" />';
                                            }

                                            if ($isMovie) {
                                                echo '<img src="/assets/icons/play.svg" class="event-media-play" alt="" />';
                                            }

                                            // Unknown for the movies recorded before 6.13.0
                                            if (!empty($file['Duration'])) {
                                                echo '<span class="event-media-duration">' . sprintf('%d:%02d', intdiv($file['Duration'], 60), $file['Duration'] % 60) . '</span>';
                                            } ?>
                                        </a>
                                        <?php
                                    endif ?>

                                    <span class="event-media-time"><?= $fileTime ?></span>

                                    <label class="event-media-checkbox-container">
                                        <?php
                                        if (is_writeable($file['File'])) {
                                            echo '<input type="checkbox" class="event-media-checkbox" file-name="' . htmlspecialchars($filePath) . '" file-id="' . $file['Id'] . '" event-id="' . $eventId . '" title="' . __('Select media file') . '" />';
                                        } else {
                                            echo '<img src="/assets/icons/warning.svg" class="icon" title="' . __('File cannot be selected: not writeable') . '" />';
                                        } ?>
                                    </label>
                                </div>

                                <p class="event-media-infos mediumopacity-cst"><?= $infos ?></p>
                            </div>
                            <?php
                        endforeach;

                        /**
                         *  If the event is still being processed by motion then print a loading icon
                         */
                        if ($item['Status'] != 'done') : ?>
                            <div class="event-row event-loading flex align-item-center justify-center">
                                <img src="/assets/icons/loading.svg" class="icon" title="<?= __('Processing event') ?>" />
                            </div>
                            <?php
                        endif ?>
                    </div>

                    <?php // Only visible when there are more files than what is printed by default, which depends on the screen (see motionui.css) ?>
                    <button type="button" class="event-show-files-btn btn-fit-tr">
                        <span><?= sprintf(__('Show all files (%d)'), count($eventFiles)) ?></span>
                        <span><?= __('Show less') ?></span>
                    </button>

                    <?php
                    if (empty($eventFiles) and $deletedFilesCount == 0 and $item['Status'] == 'done') : ?>
                        <p class="note"><?= __('No media file') ?></p>
                        <?php
                    endif;

                    if ($deletedFilesCount > 0) : ?>
                        <p class="note"><?= sprintf(_n('%d deleted file', '%d deleted files', $deletedFilesCount), $deletedFilesCount) ?></p>
                        <?php
                    endif ?>
                </div>
            </div>
            <?php
        endforeach; ?>

        <div class="flex justify-end">
            <?php \Controllers\Layout\Table\Render::paginationBtn($reloadableTableCurrentPage, $reloadableTableTotalPages); ?>
        </div>

        <?php
    endif ?>

    <?php // Inside the reloadable table, for the script to be executed again when the page changes ?>
    <script>
        $(document).ready(function () {
            loadEventDateTotalMediaSize();
            updateMediaSelection();
        });
    </script>
</div>
