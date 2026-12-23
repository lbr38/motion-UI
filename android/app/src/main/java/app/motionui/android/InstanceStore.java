package app.motionui.android;

import android.content.Context;
import android.content.SharedPreferences;
import android.util.Log;

import org.json.JSONArray;
import org.json.JSONException;

import java.util.ArrayList;
import java.util.List;

/**
 *  motion-UI servers (instances) saved in the app, and the last one opened
 *  They do not contain any secret: they are stored in plain shared preferences, and included in the backups
 */
class InstanceStore {
    private static final String TAG = "motionUI";
    private static final String PREFS = "instances";
    private static final String KEY_LIST = "list";
    private static final String KEY_LAST = "last";

    private final SharedPreferences prefs;

    InstanceStore(Context context) {
        prefs = context.getSharedPreferences(PREFS, Context.MODE_PRIVATE);
    }

    /**
     *  Return all the instances, in the order they were added
     */
    List<Instance> getAll() {
        List<Instance> instances = new ArrayList<>();

        try {
            JSONArray list = new JSONArray(prefs.getString(KEY_LIST, "[]"));

            for (int i = 0; i < list.length(); i++) {
                instances.add(Instance.fromJson(list.getJSONObject(i)));
            }
        } catch (JSONException e) {
            Log.e(TAG, "Could not read the servers list", e);
        }

        return instances;
    }

    /**
     *  Return the instance with the specified Id, or null if it does not exist
     */
    Instance get(String id) {
        if (id == null) {
            return null;
        }

        for (Instance instance : getAll()) {
            if (instance.getId().equals(id)) {
                return instance;
            }
        }

        return null;
    }

    /**
     *  Add a new instance
     */
    Instance add(String name, String url) {
        Instance instance = Instance.create(name, url);
        List<Instance> instances = getAll();

        instances.add(instance);
        save(instances);

        return instance;
    }

    /**
     *  Save the name and URL of an existing instance
     */
    void update(Instance instance) {
        List<Instance> instances = getAll();

        for (int i = 0; i < instances.size(); i++) {
            if (instances.get(i).getId().equals(instance.getId())) {
                instances.set(i, instance);
            }
        }

        save(instances);
    }

    /**
     *  Delete an instance
     */
    void delete(String id) {
        List<Instance> instances = getAll();

        instances.removeIf(instance -> instance.getId().equals(id));
        save(instances);

        if (id.equals(getLastId())) {
            prefs.edit().remove(KEY_LAST).apply();
        }
    }

    /**
     *  Return the Id of the last opened instance, or null
     */
    String getLastId() {
        return prefs.getString(KEY_LAST, null);
    }

    void setLastId(String id) {
        prefs.edit().putString(KEY_LAST, id).apply();
    }

    private void save(List<Instance> instances) {
        JSONArray list = new JSONArray();

        try {
            for (Instance instance : instances) {
                list.put(instance.toJson());
            }
        } catch (JSONException e) {
            Log.e(TAG, "Could not save the servers list", e);
            return;
        }

        prefs.edit().putString(KEY_LIST, list.toString()).apply();
    }
}
