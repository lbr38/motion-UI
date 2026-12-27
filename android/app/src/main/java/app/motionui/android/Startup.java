package app.motionui.android;

import android.content.Intent;
import android.net.Uri;
import android.os.Bundle;
import android.text.Editable;
import android.text.TextWatcher;
import android.view.View;
import android.webkit.CookieManager;
import android.widget.Button;
import android.widget.EditText;
import android.widget.LinearLayout;
import android.widget.TextView;

import androidx.annotation.NonNull;
import androidx.appcompat.app.AlertDialog;
import androidx.appcompat.app.AppCompatActivity;

import java.io.IOException;
import java.util.List;
import java.util.function.Consumer;

import okhttp3.Call;
import okhttp3.Callback;
import okhttp3.OkHttpClient;
import okhttp3.Request;
import okhttp3.Response;

/**
 *  Startup activity: list of the motion-UI servers (instances) saved in the app
 *  At launch, the instance of the launcher shortcut, or the last opened instance, is opened directly
 *  The back button on the motion-UI home page comes back to this list, to open another instance
 */
public class Startup extends AppCompatActivity {
    static final String EXTRA_INSTANCE_ID = "instanceId";

    private final OkHttpClient httpClient = new OkHttpClient();
    private InstanceStore instanceStore;
    private CredentialStore credentialStore;
    private LinearLayout instanceList;
    private TextView emptyText;
    private TextView connectionStatus;
    private Call pendingCall;

    @Override
    protected void onCreate(Bundle savedInstanceState) {
        super.onCreate(savedInstanceState);
        setContentView(R.layout.activity_startup);

        instanceStore = new InstanceStore(this);
        credentialStore = new CredentialStore(this);

        /**
         *  Move the data saved by the app version 1.0.x, if any
         */
        LegacyStorage.migrate(this, instanceStore, credentialStore);

        instanceList = findViewById(R.id.startupInstanceList);
        emptyText = findViewById(R.id.startupEmptyText);
        connectionStatus = findViewById(R.id.startupConnectionStatus);
        findViewById(R.id.startupAddBtn).setOnClickListener(view -> showInstanceDialog(null));

        refreshList();

        /**
         *  At launch, open the instance of the launcher shortcut, otherwise the last opened instance
         *  Not when the activity is recreated by the system: the user may have come back to the list on purpose
         */
        if (savedInstanceState == null) {
            String instanceId = getIntent().getStringExtra(EXTRA_INSTANCE_ID);
            Instance instance = instanceStore.get(instanceId != null ? instanceId : instanceStore.getLastId());

            if (instance != null) {
                connect(instance);
            } else if (instanceStore.getAll().isEmpty()) {
                showInstanceDialog(null);
            }
        }
    }

    @Override
    protected void onDestroy() {
        if (pendingCall != null) {
            pendingCall.cancel();
        }

        super.onDestroy();
    }

    /**
     *  Display the instances list and update the launcher shortcuts
     */
    private void refreshList() {
        List<Instance> instances = instanceStore.getAll();

        instanceList.removeAllViews();

        for (Instance instance : instances) {
            View row = getLayoutInflater().inflate(R.layout.item_instance, instanceList, false);

            ((TextView) row.findViewById(R.id.instanceName)).setText(instance.getDisplayName());
            ((TextView) row.findViewById(R.id.instanceUrl)).setText(instance.getUrl());

            row.setOnClickListener(view -> connect(instance));
            row.setOnLongClickListener(view -> {
                showInstanceActions(instance);
                return true;
            });
            row.findViewById(R.id.instanceMenuBtn).setOnClickListener(view -> showInstanceActions(instance));

            instanceList.addView(row);
        }

        emptyText.setVisibility(instances.isEmpty() ? View.VISIBLE : View.GONE);

        Shortcuts.update(this, instances);
    }

    /**
     *  Display the actions available on an instance
     */
    private void showInstanceActions(Instance instance) {
        new AlertDialog.Builder(this)
            .setTitle(instance.getDisplayName())
            .setItems(new CharSequence[]{getString(R.string.edit), getString(R.string.delete)}, (dialog, which) -> {
                if (which == 0) {
                    showInstanceDialog(instance);
                } else {
                    confirmDelete(instance);
                }
            })
            .show();
    }

    /**
     *  Display the form to add a new instance, or to edit an existing one
     */
    private void showInstanceDialog(Instance existing) {
        View view = getLayoutInflater().inflate(R.layout.dialog_instance, null);
        EditText nameInput = view.findViewById(R.id.instanceNameInput);
        EditText urlInput = view.findViewById(R.id.instanceUrlInput);
        TextView httpWarning = view.findViewById(R.id.instanceHttpWarning);
        TextView testStatus = view.findViewById(R.id.instanceTestStatus);

        /**
         *  Warn the user that the password and the session travel unencrypted with http://
         */
        urlInput.addTextChangedListener(new TextWatcher() {
            @Override
            public void beforeTextChanged(CharSequence text, int start, int count, int after) {
            }

            @Override
            public void onTextChanged(CharSequence text, int start, int before, int count) {
            }

            @Override
            public void afterTextChanged(Editable text) {
                httpWarning.setVisibility(text.toString().trim().startsWith("http://") ? View.VISIBLE : View.GONE);
            }
        });

        if (existing != null) {
            nameInput.setText(existing.getName());
            urlInput.setText(existing.getUrl());
        }

        AlertDialog dialog = new AlertDialog.Builder(this)
            .setTitle(existing == null ? R.string.instance_add_title : R.string.instance_edit_title)
            .setView(view)
            .setPositiveButton(R.string.save, null)
            .setNegativeButton(R.string.cancel, null)
            .create();

        /**
         *  The click on the save button is handled here, so that the dialog stays open when the URL is invalid
         */
        dialog.setOnShowListener(shownDialog -> dialog.getButton(AlertDialog.BUTTON_POSITIVE).setOnClickListener(button -> {
            String name = nameInput.getText().toString().trim();
            String url = urlInput.getText().toString().trim();
            int error = Instance.validateUrl(url);

            if (error != 0) {
                urlInput.setError(getString(error));
                return;
            }

            // Open a new instance right away
            if (existing == null) {
                Instance instance = instanceStore.add(name, url);

                dialog.dismiss();
                refreshList();
                connect(instance);
                return;
            }

            if (url.equals(existing.getUrl())) {
                dialog.dismiss();
                updateInstance(existing, name, url);
                return;
            }

            /**
             *  The URL has changed: test it first, a typo must not replace a working server
             */
            Instance candidate = new Instance(existing.getId(), name, url);
            Button saveBtn = dialog.getButton(AlertDialog.BUTTON_POSITIVE);

            connectionStatus.setText("");
            testStatus.setText(getString(R.string.connecting, candidate.getDisplayName()));
            testStatus.setVisibility(View.VISIBLE);
            nameInput.setEnabled(false);
            urlInput.setEnabled(false);
            saveBtn.setEnabled(false);

            checkConnection(candidate, connectionError -> {
                // The form has been cancelled during the test
                if (!dialog.isShowing()) {
                    return;
                }

                if (connectionError == null) {
                    dialog.dismiss();
                    updateInstance(existing, name, url);
                    return;
                }

                testStatus.setVisibility(View.GONE);
                nameInput.setEnabled(true);
                urlInput.setEnabled(true);
                saveBtn.setEnabled(true);

                /**
                 *  The server may be unreachable for a good reason (e.g. turned off, or VPN needed): let the user decide
                 */
                new AlertDialog.Builder(this)
                    .setTitle(R.string.instance_test_failed_title)
                    .setMessage(getString(R.string.instance_test_failed_message, connectionError))
                    .setPositiveButton(R.string.save_anyway, (confirmDialog, which) -> {
                        dialog.dismiss();
                        updateInstance(existing, name, url);
                    })
                    .setNegativeButton(R.string.cancel, null)
                    .show();
            });
        }));

        dialog.show();
    }

    /**
     *  Save the new name and URL of an instance
     */
    private void updateInstance(Instance instance, String name, String url) {
        // The stored credentials are bound to the server: forget them if the server changes
        if (!Instance.origin(Uri.parse(url)).equals(instance.getOrigin())) {
            credentialStore.delete(instance.getId());
        }

        instance.setName(name);
        instance.setUrl(url);
        instanceStore.update(instance);

        refreshList();
    }

    /**
     *  Ask for confirmation before deleting an instance
     */
    private void confirmDelete(Instance instance) {
        new AlertDialog.Builder(this)
            .setTitle(R.string.instance_delete_title)
            .setMessage(getString(R.string.instance_delete_message, instance.getDisplayName()))
            .setPositiveButton(R.string.delete, (dialog, which) -> deleteInstance(instance))
            .setNegativeButton(R.string.cancel, null)
            .show();
    }

    /**
     *  Delete an instance and what the app kept about it: credentials, cookies (session and persistent login token), shortcut
     */
    private void deleteInstance(Instance instance) {
        instanceStore.delete(instance.getId());
        credentialStore.delete(instance.getId());
        clearCookies(instance);
        Shortcuts.disable(this, instance.getId());

        connectionStatus.setText("");
        refreshList();
    }

    /**
     *  Expire the cookies of the instance (best effort: only the cookies of the "/" path are visible here)
     *  Note: cookies are not isolated by port, the session of another instance on the same host is closed too
     */
    private void clearCookies(Instance instance) {
        CookieManager cookieManager = CookieManager.getInstance();
        String cookies = cookieManager.getCookie(instance.getUrl());

        if (cookies == null) {
            return;
        }

        for (String cookie : cookies.split(";")) {
            String name = cookie.split("=", 2)[0].trim();

            if (!name.isEmpty()) {
                cookieManager.setCookie(instance.getUrl(), name + "=; Max-Age=0; Path=/");
            }
        }

        cookieManager.flush();
    }

    /**
     *  Check that the instance is reachable, then open it
     */
    private void connect(Instance instance) {
        connectionStatus.setText(getString(R.string.connecting, instance.getDisplayName()));

        checkConnection(instance, connectionError -> {
            if (connectionError == null) {
                open(instance);
            } else {
                connectionStatus.setText(connectionError);
            }
        });
    }

    /**
     *  Check that the instance is reachable, and cancel the previous check if it is still running
     *  The callback is called on the UI thread, with the error message to display, or null if the instance is reachable
     *  It is not called if the check is cancelled
     */
    private void checkConnection(Instance instance, Consumer<String> callback) {
        if (pendingCall != null) {
            pendingCall.cancel();
        }

        Request request;

        try {
            request = new Request.Builder().url(instance.getUrl()).build();
        } catch (IllegalArgumentException e) {
            callback.accept(getString(R.string.connection_error, e.getMessage()));
            return;
        }

        Call call = httpClient.newCall(request);
        pendingCall = call;

        call.enqueue(new Callback() {
            @Override
            public void onFailure(@NonNull Call call, @NonNull IOException e) {
                runOnUiThread(() -> {
                    if (!call.isCanceled() && !isFinishing()) {
                        callback.accept(getString(R.string.connection_error, e.getMessage()));
                    }
                });
            }

            @Override
            public void onResponse(@NonNull Call call, @NonNull Response response) {
                // URL of the last response, after the redirects
                String finalUrl = response.request().url().toString();
                boolean successful = response.isSuccessful();
                int code = response.code();
                response.close();

                runOnUiThread(() -> {
                    if (call.isCanceled() || isFinishing()) {
                        return;
                    }

                    if (!successful) {
                        callback.accept(getString(R.string.connection_failed, "HTTP " + code));
                    } else if (!instance.isSameOrigin(Uri.parse(finalUrl))) {
                        // e.g. http:// redirected to https://: the app only opens the pages of the configured origin
                        callback.accept(getString(R.string.connection_redirected, finalUrl));
                    } else {
                        callback.accept(null);
                    }
                });
            }
        });
    }

    /**
     *  Open the instance in the MainActivity
     */
    private void open(Instance instance) {
        instanceStore.setLastId(instance.getId());
        Shortcuts.reportUsed(this, instance.getId());
        connectionStatus.setText("");

        startActivity(new Intent(this, MainActivity.class).putExtra(EXTRA_INSTANCE_ID, instance.getId()));
    }
}
