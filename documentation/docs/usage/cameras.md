## Add a new camera

From the **Cameras and stream** page:

**Step 1:** Click the ``Add camera`` button.

**Step 2:** Specify the camera name.

**Step 3:** Specify the camera device (e.g. ``/dev/video0``) or the network camera URL (e.g. ``http://...`` or ``rtsp://...``). To use a device, the container must have access to it (see **USB cameras** in [installation](../getting-started/installation.md#pull-and-run-the-docker-image)).

**Step 4:** Choose the resolution and the frame rate. They must match those of the camera.

**Step 5:** Enable ``AUTHENTICATION`` and specify the credentials if the stream is protected by a login and password (be sure to check the **Notes** section below).

**Step 6:** Choose to enable motion detection or not. This will generate a new motion configuration file for this camera.

**Step 7:** Click the ``Add`` button.

[![Add a new camera](https://github.com/user-attachments/assets/0413cb57-a87f-4779-87ca-7bcbe8e50fa5)](https://github.com/user-attachments/assets/0413cb57-a87f-4779-87ca-7bcbe8e50fa5)

!!! warning "Notes"
    If you specify **authentication credentials** for a camera, be aware that they will be stored in **clear text** in the Motion-UI database and will be used to authenticate using the **HTTP Authorization (Basic) header**.


## Configure camera global & detection settings

From the **Cameras and stream** page:

**Step 1:** Click the :material-cog: ``Camera settings`` button of the camera. The panel that opens is titled with the name of the camera.

**Step 2:** From here you can change the camera global settings, the rotation of the image, etc. See [Camera settings](../configuration/camera-settings.md) for the description of all the settings.

**Step 3:** Click the ``Save`` button.

You can also edit the raw motion detection settings of the camera with the ``Configure`` button, in the ``CONFIGURE MOTION DETECTION`` section (see [Motion parameters](../configuration/camera-settings.md#motion-parameters)). Be sure that you know what you are doing. You can check the official [Motion documentation](https://motion-project.github.io/motionv5_config.html#Configuration_OptionsTopic) for more information on each parameter.

[![Configure a camera](https://github.com/user-attachments/assets/42c09a68-b4d1-4950-aa8c-b5dbebf18f52)](https://github.com/user-attachments/assets/42c09a68-b4d1-4950-aa8c-b5dbebf18f52)


## Delete a camera

From the **Cameras and stream** page:

**Step 1:** Click the :material-cog: ``Camera settings`` button of the camera.

**Step 2:** Click the ``Delete`` button at the bottom of the panel.

[![Delete a camera](https://github.com/user-attachments/assets/8c8b69e1-7a52-443f-b03b-6e3917a3c848)](https://github.com/user-attachments/assets/8c8b69e1-7a52-443f-b03b-6e3917a3c848)
