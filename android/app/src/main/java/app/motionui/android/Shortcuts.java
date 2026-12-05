package app.motionui.android;

import android.content.Context;
import android.content.Intent;
import android.content.pm.ShortcutInfo;
import android.content.pm.ShortcutManager;
import android.graphics.drawable.Icon;
import android.util.Log;

import java.util.ArrayList;
import java.util.Collections;
import java.util.List;

/**
 *  Launcher shortcuts (long press on the app icon): one per instance, to open it directly
 *  The shortcuts only carry the instance Id: the URL is always read from the app storage
 */
final class Shortcuts {
    private static final String TAG = "motionUI";

    private Shortcuts() {
    }

    /**
     *  Publish one shortcut per instance (as many as the launcher allows)
     */
    static void update(Context context, List<Instance> instances) {
        ShortcutManager manager = context.getSystemService(ShortcutManager.class);

        if (manager == null) {
            return;
        }

        List<ShortcutInfo> shortcuts = new ArrayList<>();
        int max = manager.getMaxShortcutCountPerActivity();

        for (Instance instance : instances) {
            if (shortcuts.size() >= max) {
                break;
            }

            Intent intent = new Intent(context, SplashScreen.class)
                .setAction(Intent.ACTION_VIEW)
                .putExtra(Startup.EXTRA_INSTANCE_ID, instance.getId())
                .addFlags(Intent.FLAG_ACTIVITY_NEW_TASK | Intent.FLAG_ACTIVITY_CLEAR_TASK);

            shortcuts.add(new ShortcutInfo.Builder(context, instance.getId())
                .setShortLabel(instance.getDisplayName())
                .setLongLabel(instance.getDisplayName())
                .setIcon(Icon.createWithResource(context, R.mipmap.ic_launcher))
                .setIntent(intent)
                .setRank(shortcuts.size())
                .build());
        }

        try {
            manager.setDynamicShortcuts(shortcuts);
        } catch (IllegalStateException e) {
            // Rate limited by the system: the shortcuts will be updated next time
            Log.w(TAG, "Could not update the launcher shortcuts", e);
        }
    }

    /**
     *  Disable the shortcut of a deleted instance
     *  A shortcut pinned on the home screen can not be removed by the app, it is greyed out instead
     */
    static void disable(Context context, String instanceId) {
        ShortcutManager manager = context.getSystemService(ShortcutManager.class);

        if (manager != null) {
            manager.disableShortcuts(Collections.singletonList(instanceId), context.getString(R.string.shortcut_disabled));
        }
    }

    /**
     *  Tell the launcher that the instance has been opened (used to rank the shortcuts)
     */
    static void reportUsed(Context context, String instanceId) {
        ShortcutManager manager = context.getSystemService(ShortcutManager.class);

        if (manager != null) {
            manager.reportShortcutUsed(instanceId);
        }
    }
}
