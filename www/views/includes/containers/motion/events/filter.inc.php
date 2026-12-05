<?php
// Get date from cookies if there are (valid and not in the future), else set today's date
if (empty($_COOKIE['event-date']) or !\Controllers\Utils\Validate::isDate($_COOKIE['event-date']) or $_COOKIE['event-date'] > DATE_YMD) {
    $eventDate = DATE_YMD;
} else {
    $eventDate = $_COOKIE['event-date'];
} ?>

<section class="main-container">
    <div class="events-filters flex flex-wrap align-item-center column-gap-20">
        <div>
            <h6><?= __('SELECT DATE') ?></h6>
            <div class="flex align-item-center column-gap-5">
                <button type="button" class="event-date-btn pagination-btn-previous" title="<?= __('Previous day') ?>">❮</button>
                <input type="date" class="input-medium event-date-input" value="<?= $eventDate ?>" max="<?= DATE_YMD ?>" server-time="<?= date('c') ?>" autocomplete="off" />
                <button type="button" class="event-date-btn pagination-btn-next" title="<?= __('Next day') ?>" <?= $eventDate == DATE_YMD ? 'disabled' : '' ?>>❯</button>
            </div>
        </div>

        <div>
            <h6><?= __('FILTER BY CAMERA') ?></h6>
            <select id="events-filter-cameras" class="select-large" multiple>
                <?php
                foreach ($cameras as $camera) :
                    if (!empty($_COOKIE['tmp/events-filter-cameras']) and is_string($_COOKIE['tmp/events-filter-cameras']) and in_array($camera['Id'], explode(',', $_COOKIE['tmp/events-filter-cameras']))) {
                        $selected = 'selected';
                    } else {
                        $selected = '';
                    } ?>

                    <option value="<?= $camera['Id'] ?>" <?= $selected ?>><?= $camera['Name'] ?></option>
                    <?php
                endforeach ?>
            </select>
        </div>
    </div>
</section>

<script>
    $('#events-filter-cameras').ready(function(){
        myselect2.convert('select#events-filter-cameras', <?= json_encode(__('Select camera(s)...')) ?>, false);
    });
</script>