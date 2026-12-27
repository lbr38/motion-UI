<section class="main-container reloadable-container" container="motion/events/list">
    <div id="events-captures-div">
        <?php \Controllers\Layout\Table\Render::render('motion/events'); ?>

        <div id="motion-events-captures-acquit-container">
            <?php
            if ($unseenEventsTotal > 0) : ?>
                <div class="slide-btn-medium-green acquit-events-btn" title="<?= __('Mark all events as seen') ?>">
                    <img src="/assets/icons/enabled.svg" />
                    <span><?= __('Mark all events as seen') ?></span>
                </div>
                <?php
            endif ?>
        </div>
    </div>
</section>
