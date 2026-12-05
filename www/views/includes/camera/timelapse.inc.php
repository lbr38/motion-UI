<div class="timelapse-header">
    <div>
        <p class="timelapse-camera uppercase"><?= $cameraName ?></p>
        <p class="timelapse-position mediumopacity-cst"></p>
    </div>

    <div>
        <button type="button" class="timelapse-btn timelapse-fullscreen-btn" title="<?= __('Fullscreen') ?>">
            <img src="/assets/icons/fullscreen.svg" />
        </button>

        <button type="button" class="timelapse-btn close-timelapse-btn" title="<?= __('Close timelapse') ?>">
            <img src="/assets/icons/close.svg" />
        </button>
    </div>
</div>

<!-- The pictures are loaded and printed by Timelapse.js -->
<div class="timelapse-picture" camera-id="<?= $cameraId ?>" date="<?= $date ?>" pictures="<?= htmlspecialchars(json_encode($pictures)) ?>" index="<?= $index ?>">
    <?php
    if (empty($pictures)) : ?>
        <div class="empty-state">
            <p class="empty-state-title"><?= __('No timelapse images for this date yet') ?></p>
        </div>
        <?php
    endif ?>
</div>

<div class="timelapse-footer">
    <?php
    if (!empty($pictures)) : ?>
        <button type="button" id="timelapse-play-btn" class="timelapse-btn" title="<?= __('Play timelapse') ?>" <?= count($pictures) == 1 ? 'disabled' : '' ?>>
            <img src="/assets/icons/play.svg" />
        </button>

        <button type="button" id="timelapse-pause-btn" class="timelapse-btn hide" title="<?= __('Pause timelapse') ?>">
            <img src="/assets/icons/pause.svg" />
        </button>

        <div class="timelapse-slider">
            <p class="timelapse-first-time mediumopacity-cst"></p>
            <input id="picture-slider" type="range" min="0" max="<?= count($pictures) - 1 ?>" value="<?= $index ?>" />
            <p class="timelapse-last-time mediumopacity-cst"></p>
        </div>
        <?php
    endif ?>

    <input id="timelapse-date-input" type="date" class="input-medium" max="<?= date('Y-m-d') ?>" value="<?= $date ?>" />

    <?php
    if (!empty($pictures)) : ?>
        <select id="timelapse-speed-input" class="select-medium">
            <?php
            foreach ([2, 5, 10, 25, 40] as $speed) : ?>
                <option value="<?= $speed ?>" <?= $speed == 25 ? 'selected' : '' ?>><?= sprintf(__('%d images/s'), $speed) ?></option>
                <?php
            endforeach ?>
        </select>
        <?php
    endif ?>
</div>
