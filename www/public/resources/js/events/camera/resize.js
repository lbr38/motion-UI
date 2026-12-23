/**
 *  Event: resize a camera in the grid, by dragging its left or right edge
 *  The camera takes up a whole number of columns, saved once the edge is released
 */
$(document).on('pointerdown', '.camera-resize-handle', function (e) {
    // Only the main mouse button or the first finger
    if (e.button !== 0 || !e.originalEvent.isPrimary) {
        return;
    }

    const handle = $(this);
    const cameraId = handle.attr('camera-id');
    const container = handle.closest('.camera-container');
    const grid = container.parent();
    const direction = handle.hasClass('camera-resize-handle-left') ? -1 : 1;
    const startX = e.clientX;

    // Number of columns of the grid, and width of one of them (gap included)
    const gridColumns = grid.css('grid-template-columns').split(' ').length;
    const gap = parseFloat(grid.css('column-gap'));
    const columnWidth = (grid.width() + gap) / gridColumns;

    // Saved number of columns, and the one displayed: it can be lower if the grid has less columns
    const savedColumns = container[0].style.getPropertyValue('--camera-columns');
    const startColumns = Math.round((container.outerWidth() + gap) / columnWidth);
    let columns = startColumns;

    // Keep receiving the events when the pointer leaves the handle
    this.setPointerCapture(e.pointerId);
    handle.addClass('resizing');

    handle.on('pointermove.resize', function (e) {
        const offset = Math.round((e.clientX - startX) * direction / columnWidth);

        columns = Math.min(Math.max(startColumns + offset, 1), gridColumns);
        container[0].style.setProperty('--camera-columns', columns);
    });

    // Triggered when the pointer is released, or when the browser cancels the move
    handle.on('lostpointercapture.resize', function () {
        handle.off('.resize').removeClass('resizing');

        // Nothing to save if the displayed size is the same
        if (columns == startColumns) {
            container[0].style.setProperty('--camera-columns', savedColumns);
            return;
        }

        ajaxRequest(
            // Controller:
            'camera/stream',
            // Action:
            'resize',
            // Data:
            {
                id: cameraId,
                columns: columns
            },
            // Print success alert:
            false,
            // Print error alert:
            true
        ).catch(function () {
            // Back to the previous size
            container[0].style.setProperty('--camera-columns', savedColumns);
        });
    });
});
