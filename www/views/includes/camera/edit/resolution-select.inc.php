<?php
/**
 *  Resolution field of a stream, in camera add / edit form
 *  Expects $resolutionStream ('main' or 'secondary') and $resolution (current resolution, e.g. 1920x1080)
 */
$commonResolutions = \Controllers\Camera\Param\Resolution::COMMON; ?>

<div class="flex align-item-center column-gap-10">
    <select class="form-param" param-name="<?= $resolutionStream ?>-stream-resolution">
        <?php
        // The current resolution is not a common one: it has been typed by the user or detected from the stream
        if (!isset($commonResolutions['16/9'][$resolution]) and !isset($commonResolutions['4/3'][$resolution])) {
            echo '<option value="' . $resolution . '" selected>' . $resolution . '</option>';
        }

        foreach (['16/9' => __('16/9 resolutions:'), '4/3' => __('4/3 resolutions:')] as $ratio => $label) {
            echo '<optgroup label="' . $label . '">';

            foreach ($commonResolutions[$ratio] as $value => $text) {
                echo '<option value="' . $value . '"' . ($value === $resolution ? ' selected' : '') . '>' . $text . '</option>';
            }

            echo '</optgroup>';
        } ?>
    </select>
    <img src="/assets/icons/loading.svg" class="icon-np <?= $resolutionStream ?>-stream-resolution-loading hide" />
</div>
