/**
 *  The list of containers that must use Morphdom to update their content
 *  @type {Array}
 */
const containersUsingMorphdom = [
    'buttons/top',
    'motion/events/list',
];

/**
 *  The functions to execute before a container is reloaded, with its new content as parameter
 */
const preReloadFunctions = {
    'motion/events/list': function (html) {
        // Shift the events list without mixing up its events and media files
        alignEventsList(html);
    }
};

/**
 *  The functions to execute after a container is reloaded
 */
const postReloadFunctions = {
    'motion/events/list': function () {
        // Selected media files may not be in the list anymore
        updateMediaSelection();
        // The event being viewed may have new media files
        mymotionviewer.update();
        // Reload total media size for events date selector
        loadEventDateTotalMediaSize();
    }
};

/**
 *  Morphdom skip rules for specific containers
 *  @type {Object}
 */
const morphdomSkipRules = {
    'buttons/top': [
        // The CPU usage is updated on its own, see System.js
        { element: '#cpu-usage-container', skipIf: 'always' }
    ],
    'motion/events/list': [
        // Keep the events whose all media files are shown as they are
        { element: '.event-camera', preserveClasses: ['event-camera-expanded'] },
        // The new events are marked as seen once printed: keep their label until the user leaves the page
        { element: '.event-container', preserveClasses: ['new-event'] }
    ]
};

/**
 *  Default morphdom skip rules, apply to all containers
 *  @type {Array}
 */
const defaultMorphdomSkipRules = [
    { element: 'INPUT[type="checkbox"]', skipIf: 'checked' },
    { element: 'CANVAS', skipIf: 'always' }
];
