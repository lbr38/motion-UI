<section class="top-buttons margin-top-5 margin-bottom-30 reloadable-container" container="buttons/top">
    <div class="flex column-gap-5 align-item-center">
        <div id="cpu-usage-container" class="flex column-gap-8 align-item-center margin-left-15" title="<?= __('CPU usage') ?>">
            <div class="status-icon">
                <img src="/assets/icons/cpu.svg" class="icon-medium icon-np lowopacity-cst margin-right-0" />
                <span id="cpu-usage-icon" class="round-item"></span>
            </div>
            <p id="cpu-usage" class="lowopacity-cst font-size-12"><img id="cpu-usage-loading" src="/assets/icons/loading.svg" class="icon-medium" /></p>
        </div>

        <?php
        if ($serviceStatus == 'running') {
            $iconColor = 'red-blink';
            $title = __('Motion detection is running');
        }
        if ($serviceStatus == 'stopped') {
            $iconColor = 'gray';
            $title = __('Motion detection is stopped');
        } ?>

        <div class="status-icon" title="<?= $title ?>">
            <img src="/assets/icons/motion.svg" class="icon-medium icon-np lowopacity-cst margin-right-0" />
            <span class="round-item bkg-<?= $iconColor ?>"></span>
        </div>
    </div>
   
    <div class="margin-right-20">
        <div class="relative">
            <?php
            if (IS_ADMIN and NOTIFICATION > 0) : ?>
                <span class="notification-count"><?= NOTIFICATION ?></span>
                <?php
            endif ?>

            <img src="/assets/icons/menu.svg" class="pointer lowopacity get-panel-btn" panel="buttons/menu" title="<?= __('Open menu') ?>" />
        </div>
    </div>

    <script>
        $(document).ready(function () {
            mysystem.watchCpuUsage();
        });
    </script>
</section>