<section class="main-container reloadable-container" container="motion/stats/list">
    <div>
        <h6><?= __('SELECT PERIOD') ?></h6>
        <div class="pointer input-daterangepicker input-large echart-range" chart-id="motion-event-chart motion-status-chart system-cpu-usage-chart system-memory-usage-chart system-disk-usage-chart" range="last-24-hours">
            <p><?= __('Last 24 Hours') ?></p>
        </div>
        <p id="monitoring-retention-note" class="note margin-top-10 hide"><?= sprintf(__('CPU, memory and disk usage are only kept for %d days.'), \Controllers\Service\Unit\Monitoring::RETENTION) ?></p>
    </div>

    <div id="motion-stats-container" class="margin-top-30">
        <div class="echart-container div-generic-blue">
            <div id="motion-event-chart-loading" class="echart-loading">
                <img src="/assets/icons/loading.svg" class="icon-np" />
            </div>

            <div id="motion-event-chart" class="echart"></div>
        </div>

        <div class="echart-container div-generic-blue">
            <div id="motion-status-chart-loading" class="echart-loading">
                <img src="/assets/icons/loading.svg" class="icon-np" />
            </div>

            <div id="motion-status-chart" class="echart"></div>
        </div>

        <div class="echart-container div-generic-blue">
            <div id="system-cpu-usage-chart-loading" class="echart-loading">
                <img src="/assets/icons/loading.svg" class="icon-np" />
            </div>

            <div id="system-cpu-usage-chart" class="echart"></div>
        </div>

        <div class="echart-container div-generic-blue">
            <div id="system-memory-usage-chart-loading" class="echart-loading">
                <img src="/assets/icons/loading.svg" class="icon-np" />
            </div>

            <div id="system-memory-usage-chart" class="echart"></div>
        </div>

        <div class="echart-container div-generic-blue">
            <div id="system-disk-usage-chart-loading" class="echart-loading">
                <img src="/assets/icons/loading.svg" class="icon-np" />
            </div>

            <div id="system-disk-usage-chart" class="echart"></div>
        </div>
    </div>

    <script>
        $(document).ready(function() {
            mydaterangepicker.convert('div.echart-range[chart-id~="motion-event-chart"]', 'last-24-hours');

            // Print the note when the selected period starts before the oldest measures
            $('div.echart-range[chart-id~="motion-event-chart"]').on('change', function () {
                $('#monitoring-retention-note').toggleClass('hide', $(this).attr('start') >= moment().subtract(<?= \Controllers\Service\Unit\Monitoring::RETENTION ?>, 'days').unix());
            });

            new EChart('line', 'motion-event-chart');
            new EChart('line', 'motion-status-chart');
            new EChart('line', 'system-cpu-usage-chart');
            new EChart('line', 'system-memory-usage-chart');
            new EChart('line', 'system-disk-usage-chart');
        });
    </script>
</section>
