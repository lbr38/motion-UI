## Set up motion detection alerts

!!! warning "Requirement"
    You will need to configure an SPF DNS record to allow your server FQDN to send emails.

From the **Motion detection** page:

**Step 1:** Click the ``Alerts`` switch to turn it ``ON``.

[![Alerts switch](https://github.com/user-attachments/assets/8956f4e9-7575-4a26-97ee-74e6f979b6e3)](https://github.com/user-attachments/assets/8956f4e9-7575-4a26-97ee-74e6f979b6e3)

**Step 2:** Click the :material-cog: ``Configure alerts`` button next to the switch to show the **CONFIGURE ALERTS** panel.

**Step 3:** Define the alerts time period for every day of the week and one or more mail recipients (separated by a comma).

**Step 4:** Click the ``Save`` button.

[![Configure alerts](https://github.com/user-attachments/assets/061323a7-9891-4dbb-848a-be346e301fd5)](https://github.com/user-attachments/assets/061323a7-9891-4dbb-848a-be346e301fd5)

An email is sent when a new event starts, then for each video or picture recorded. The file is attached to the email if it is smaller than 10 MB.

!!! info "Notes"
    - Specify **Start:** ``--:--`` and **End:** ``--:--`` if you wish not to receive any alert on a specific day of the week.
    - Specify **Start:** ``00:00`` and **End:** ``00:00`` if you wish to receive alerts **24 hours a day**.

## Send a test email

Once the recipients are saved, a ``Send test email`` button is displayed at the bottom of the **CONFIGURE ALERTS** panel. Use it to check that emails are received.

If they are not, see [Troubleshooting](../administration/troubleshooting.md#emails).

!!! tip
    To be notified when a camera goes offline, see [Monitoring](../configuration/camera-settings.md#monitoring).
