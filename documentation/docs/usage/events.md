An event starts when motion is detected by a camera and ends when there is no more motion. The videos and pictures recorded in the meantime are attached to the event.

## Browse the events

The **Motion events** page displays the events of the selected day:

- Use the date field or the ``❮`` and ``❯`` buttons to select another day.
- Use the ``FILTER BY CAMERA`` field to only display the events of some cameras.

If there is no event for the selected day, a button takes you to the last day with events.

New events are marked with a ``New`` label, and their number is displayed on the icon of the page. Use the ``Mark all events as seen`` button to mark them all as seen at once.


## View videos and pictures

Click on a video or a picture to open it in full screen. The videos of the same event are played one after the other.

The following keyboard shortcuts are available. On a mobile device, swipe to the left or to the right to change file.

| Key | Action |
|---|---|
| ++arrow-left++ / ++arrow-right++ | Previous / next file of the event |
| ++space++ | Play or pause the video |
| ++delete++ | Delete the file (++enter++ to confirm), administrators only |
| ++esc++ | Close |


## Download or delete files

To download or delete a single file, open it and use the buttons of the viewer.

To download or delete several files at once:

**Step 1:** Select the files with their checkbox, or select all the files of an event with the checkbox of the event.

**Step 2:** Click the ``Download`` or ``Delete`` button. Only administrators can delete files.


## Retention

The files are automatically deleted after a number of days defined for each camera (30 days by default), see `EVENTS MEDIAS RETENTION` in the [camera settings](../configuration/camera-settings.md#motion-detection).

On the host, the files are stored in the ``motionui-captures`` volume, see [Backup and restore](../administration/backup-restore.md).
