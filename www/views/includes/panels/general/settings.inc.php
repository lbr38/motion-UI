<?php ob_start(); ?>

<h6><?= __('HOME PAGE') ?></h6>

<form id="settings-form">
    <p class="note"><?= __('Motion-UI start page.') ?></p>
    <select class="settings-param" setting-name="home-page">
        <option value="live" <?php echo (HOME_PAGE === 'live') ? 'selected' : '' ?>><?= __('Cameras and stream page') ?></option>
        <option value="motion" <?php echo (HOME_PAGE === 'motion') ? 'selected' : '' ?>><?= __('Motion buttons page') ?></option>
        <option value="events" <?php echo (HOME_PAGE === 'events') ? 'selected' : '' ?>><?= __('Motion events page') ?></option>
        <option value="stats" <?php echo (HOME_PAGE === 'stats') ? 'selected' : '' ?>><?= __('Motion stats page') ?></option>
    </select>

    <h6><?= __('DEBUG MODE') ?></h6>
    <p class="note"><?= __('Debug mode will display additional information on the interface.') ?></p>
    <label class="onoff-switch-label">
        <input id="debug-mode-btn" class="onoff-switch-input" type="checkbox" value="true" <?php echo \Controllers\App\DebugMode::enabled() === true ? 'checked' : ''; ?>>
        <span class="onoff-switch-slider"></span>
    </label>

    <br>
    <br>
    <button type="submit" class="btn-small-green" title="<?= __('Save') ?>"><?= __('Save') ?></button>
</form>

<?php
$content = ob_get_clean();
$slidePanelName = 'general/settings';
$slidePanelTitle = __('GLOBAL SETTINGS');

include(ROOT . '/views/includes/slide-panel.inc.php');