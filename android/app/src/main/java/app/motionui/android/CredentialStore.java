package app.motionui.android;

import android.content.Context;
import android.content.SharedPreferences;
import android.security.keystore.KeyGenParameterSpec;
import android.security.keystore.KeyProperties;
import android.util.Base64;
import android.util.Log;

import org.json.JSONException;
import org.json.JSONObject;

import java.io.IOException;
import java.nio.charset.StandardCharsets;
import java.security.GeneralSecurityException;
import java.security.Key;
import java.security.KeyStore;

import javax.crypto.Cipher;
import javax.crypto.KeyGenerator;
import javax.crypto.SecretKey;
import javax.crypto.spec.GCMParameterSpec;

/**
 *  Credentials of the instances whose server does not provide persistent login tokens (no "Remember me" checkbox on the login page,
 *  older motion-UI versions): they are needed to log in again automatically when the session expires
 *  With a server that provides them, the app checks "Remember me" and never stores the password (see MainActivity)
 *
 *  The credentials are encrypted with an AES-256-GCM key generated in the Android Keystore (the key can not be extracted from the
 *  device), and bound to the origin of the instance (GCM additional authenticated data): they can not be decrypted for another server
 *  They are excluded from the backups (see res/xml/backup_rules.xml and data_extraction_rules.xml), as the key is never backed up
 */
class CredentialStore {
    private static final String TAG = "motionUI";
    private static final String PREFS = "credentials";
    private static final String KEYSTORE = "AndroidKeyStore";
    private static final String KEY_ALIAS = "motionui_credentials";
    private static final String TRANSFORMATION = "AES/GCM/NoPadding";
    private static final int TAG_LENGTH = 128;

    static class Credentials {
        final String username;
        final String password;

        Credentials(String username, String password) {
            this.username = username;
            this.password = password;
        }
    }

    private final SharedPreferences prefs;

    CredentialStore(Context context) {
        prefs = context.getSharedPreferences(PREFS, Context.MODE_PRIVATE);
    }

    /**
     *  Return the credentials of the instance, or null if there are none
     */
    Credentials get(Instance instance) {
        String value = prefs.getString(instance.getId(), null);
        String origin = instance.getOrigin();

        if (value == null || origin == null) {
            return null;
        }

        try {
            String[] parts = value.split(":", 2);

            if (parts.length != 2) {
                throw new GeneralSecurityException("Invalid format");
            }

            Cipher cipher = Cipher.getInstance(TRANSFORMATION);
            cipher.init(Cipher.DECRYPT_MODE, getKey(), new GCMParameterSpec(TAG_LENGTH, Base64.decode(parts[0], Base64.NO_WRAP)));
            cipher.updateAAD(origin.getBytes(StandardCharsets.UTF_8));

            JSONObject json = new JSONObject(new String(cipher.doFinal(Base64.decode(parts[1], Base64.NO_WRAP)), StandardCharsets.UTF_8));

            return new Credentials(json.getString("username"), json.getString("password"));
        } catch (GeneralSecurityException | IOException | JSONException | IllegalArgumentException e) {
            // Key lost, or credentials encrypted for another origin: they can not be used anymore, forget them
            Log.w(TAG, "Could not decrypt the stored credentials, deleting them");
            delete(instance.getId());

            return null;
        }
    }

    /**
     *  Encrypt and save the credentials of the instance
     */
    void save(Instance instance, String username, String password) {
        String origin = instance.getOrigin();

        if (origin == null) {
            return;
        }

        try {
            JSONObject json = new JSONObject();
            json.put("username", username);
            json.put("password", password);

            // The Keystore generates a random IV for each encryption
            Cipher cipher = Cipher.getInstance(TRANSFORMATION);
            cipher.init(Cipher.ENCRYPT_MODE, getKey());
            cipher.updateAAD(origin.getBytes(StandardCharsets.UTF_8));

            byte[] encrypted = cipher.doFinal(json.toString().getBytes(StandardCharsets.UTF_8));

            prefs.edit()
                .putString(instance.getId(), Base64.encodeToString(cipher.getIV(), Base64.NO_WRAP) + ":" + Base64.encodeToString(encrypted, Base64.NO_WRAP))
                .apply();
        } catch (GeneralSecurityException | IOException | JSONException e) {
            // The credentials are not stored: the user will have to log in again when the session expires
            Log.e(TAG, "Could not encrypt the credentials", e);
        }
    }

    /**
     *  Delete the credentials of the instance
     */
    void delete(String instanceId) {
        prefs.edit().remove(instanceId).apply();
    }

    /**
     *  Return the key from the Android Keystore, generate it if it does not exist yet
     */
    private SecretKey getKey() throws GeneralSecurityException, IOException {
        KeyStore keyStore = KeyStore.getInstance(KEYSTORE);
        keyStore.load(null);

        Key key = keyStore.getKey(KEY_ALIAS, null);

        if (key instanceof SecretKey) {
            return (SecretKey) key;
        }

        KeyGenerator generator = KeyGenerator.getInstance(KeyProperties.KEY_ALGORITHM_AES, KEYSTORE);
        generator.init(new KeyGenParameterSpec.Builder(KEY_ALIAS, KeyProperties.PURPOSE_ENCRYPT | KeyProperties.PURPOSE_DECRYPT)
            .setBlockModes(KeyProperties.BLOCK_MODE_GCM)
            .setEncryptionPaddings(KeyProperties.ENCRYPTION_PADDING_NONE)
            .setKeySize(256)
            .build());

        return generator.generateKey();
    }
}
