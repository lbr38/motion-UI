/**
 *  Event: show camera timelapse
 */
$(document).on('click','.timelapse-camera-btn',function (e) {
    // Prevent parent to be triggered
    e.stopPropagation();

    mycameratimelapse.open($(this).attr('camera-id'));
});

/**
 *  Events: buttons of the timelapse
 */
$(document).on('click','.close-timelapse-btn',function () {
    mycameratimelapse.close();
});
$(document).on('click','.timelapse-fullscreen-btn',function () {
    mycameratimelapse.toggleFullscreen();
});
$(document).on('click','#timelapse-play-btn',function () {
    mycameratimelapse.play();
});
$(document).on('click','#timelapse-pause-btn',function () {
    mycameratimelapse.pause();
});

/**
 *  Events: select another picture, by moving then releasing the slider
 */
$(document).on('input','#picture-slider',function () {
    mycameratimelapse.slide(parseInt($(this).val()));
});
$(document).on('change','#picture-slider',function () {
    mycameratimelapse.release();
});

/**
 *  Event: select another date
 */
$(document).on('change','#timelapse-date-input',function () {
    mycameratimelapse.changeDate($(this).val());
});

/**
 *  Event: select another speed
 */
$(document).on('change','#timelapse-speed-input',function () {
    mycameratimelapse.setSpeed($(this).val());
});
