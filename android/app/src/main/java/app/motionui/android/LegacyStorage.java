package app.motionui.android;

import android.content.Context;
import android.content.SharedPreferences;
import android.util.Log;

import java.io.File;
import java.security.KeyStore;

/**
 *  Migration of the data saved by the app version 1.0.x: a single server URL and its credentials, stored with
 *  EncryptedSharedPreferences (androidx.security:security-crypto, whose APIs are all deprecated)
 *  The server is added to the instances list, its credentials are moved to the CredentialStore, then the old file and its master key
 *  are deleted
 *  The security-crypto dependency is only needed by this migration: it can be removed once the 1.0.x versions are not used anymore
 */
@SuppressWarnings("deprecation")
final class LegacyStorage {
    private static final String TAG = "motionUI";
    private static final String PREFS = "motionUI_shared_preferences";

    private LegacyStorage() {
    }

    static void migrate(Context context, InstanceStore instanceStore, CredentialStore credentialStore) {
        if (!new File(context.getDataDir(), "shared_prefs/" + PREFS + ".xml").exists()) {
            return;
        }

        String masterKeyAlias = null;

        try {
            masterKeyAlias = androidx.security.crypto.MasterKeys.getOrCreate(androidx.security.crypto.MasterKeys.AES256_GCM_SPEC);

            SharedPreferences prefs = androidx.security.crypto.EncryptedSharedPreferences.create(
                PREFS,
                masterKeyAlias,
                context,
                androidx.security.crypto.EncryptedSharedPreferences.PrefKeyEncryptionScheme.AES256_SIV,
                androidx.security.crypto.EncryptedSharedPreferences.PrefValueEncryptionScheme.AES256_GCM
            );

            String url = prefs.getString("url", "").trim();
            String username = prefs.getString("username", "");
            String password = prefs.getString("password", "");

            if (Instance.validateUrl(url) == 0) {
                Instance instance = instanceStore.add("", url);
                instanceStore.setLastId(instance.getId());

                if (!username.isEmpty() && !password.isEmpty()) {
                    credentialStore.save(instance, username, password);
                }
            }
        } catch (Exception e) {
            // Unreadable data (e.g. restored from a backup without its key): there is nothing to migrate
            Log.w(TAG, "Could not migrate the data of the previous version: " + e.getClass().getSimpleName());
        }

        context.deleteSharedPreferences(PREFS);

        if (masterKeyAlias != null) {
            try {
                KeyStore keyStore = KeyStore.getInstance("AndroidKeyStore");
                keyStore.load(null);
                keyStore.deleteEntry(masterKeyAlias);
            } catch (Exception e) {
                Log.w(TAG, "Could not delete the master key of the previous version: " + e.getClass().getSimpleName());
            }
        }
    }
}
