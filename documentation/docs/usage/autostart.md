Motion detection can be started and stopped automatically, based on a **time period**, on the **presence of devices** on the local network, or both.

## Set up motion detection autostart

From the **Motion detection** page:

**Step 1:** Click the ``Autostart`` switch to turn it ``ON``.

[![Autostart switch](https://github.com/user-attachments/assets/6c444af7-03cf-4d07-90d6-ef7e2c89d539)](https://github.com/user-attachments/assets/6c444af7-03cf-4d07-90d6-ef7e2c89d539)

**Step 2:** Click the :material-cog: ``Configure autostart`` button next to the switch to show the **CONFIGURE AUTOSTART** panel.

**Step 3:** In the ``AUTOSTART TIME PERIOD`` section, define the time period for every day of the week.

**Step 4:** Click the ``Save`` button.

[![Configure autostart](https://github.com/user-attachments/assets/102045ef-d8b6-4c5d-9eca-019e8d25c9a0)](https://github.com/user-attachments/assets/102045ef-d8b6-4c5d-9eca-019e8d25c9a0)

!!! info "Notes"
    - Specify **Start:** ``--:--`` and **End:** ``--:--`` if you wish not to run motion on a specific day.
    - Specify **Start:** ``00:00`` and **End:** ``00:00`` if you wish to run motion **24 hours a day**.

## Autostart on device presence

Motion detection **starts** when **none of the configured devices** is connected to the local network (when nobody is at home). It **stops** as soon as at least one of the configured devices is connected to the local network (when someone is at home).

From the **CONFIGURE AUTOSTART** panel:

**Step 1:** Turn on the ``ENABLE AUTOSTART ON DEVICE PRESENCE`` switch.

**Step 2:** In the ``ADD A DEVICE`` section, specify the name and the IP address of the device (e.g. a smartphone), then click the ``Add`` button. Repeat this step for each device.

!!! tip
    Configure static IP addresses for your devices to be sure they never change. You can use your home router to define a static DHCP lease for each of them.

!!! warning "Time period and device presence"
    When both are configured, the **time period has priority**:

    - During the time period, motion detection is running, even if someone is at home.
    - Outside of the time period, device presence takes over.

    To rely on device presence only, specify **Start:** ``--:--`` and **End:** ``--:--`` for every day of the week.
