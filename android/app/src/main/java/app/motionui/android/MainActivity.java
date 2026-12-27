package app.motionui.android;

import androidx.appcompat.app.AppCompatActivity;
import androidx.webkit.WebViewCompat;
import androidx.webkit.WebViewFeature;
import android.widget.Toast;
import android.app.DownloadManager;
import android.content.Intent;
import android.content.ActivityNotFoundException;
import android.content.pm.PackageManager;
import android.content.res.Configuration;
import android.net.Uri;
import android.os.Environment;
import android.os.Bundle;
import android.util.Log;
import android.view.KeyEvent;
import android.webkit.DownloadListener;
import android.webkit.WebResourceRequest;
import android.webkit.WebSettings;
import android.webkit.WebView;
import android.webkit.WebViewClient;
import android.webkit.CookieManager;
import android.Manifest;
import androidx.core.app.ActivityCompat;
import androidx.core.content.ContextCompat;
import androidx.annotation.NonNull;

import org.json.JSONException;
import org.json.JSONObject;

import java.util.Collections;

/**
 *  MainActivity
 *  This is the main activity of the app: the motion-UI web interface of an instance
 *  It is not exported: only the app can open it, with the Id of a saved instance (never with an URL)
 */
public class MainActivity extends AppCompatActivity {
    private static final int STORAGE_PERMISSION_REQUEST_CODE = 1001;

    /**
     *  Name of the JavaScript object injected in the pages of the instance (and only them), used by the login form to send the
     *  credentials typed by the user (servers without persistent login tokens only)
     */
    private static final String JS_OBJECT = "motionUIApp";

    /**
     *  Return the login page status, or null if the page is not the login page:
     *  - remember: the server provides persistent login tokens ("Remember me" checkbox)
     *  - error: a login error is displayed (do not log in automatically again)
     *  - logout: the user has logged out on purpose (do not log in automatically again)
     *  The login form is identified by its action, which is the same in all the motion-UI versions
     */
    private static final String LOGIN_FORM_JS = "var form = document.querySelector('form[action=\"/login\"]');"
        + "if (form && (!form.querySelector('[name=username]') || !form.querySelector('[name=password]'))) { form = null; }";

    private static final String DETECT_LOGIN_JS = "(function () {"
        + LOGIN_FORM_JS
        + "if (!form) { return null; }"
        + "return {"
        + "remember: form.querySelector('input[name=remember]') !== null,"
        + "error: document.querySelector('#login-error') !== null,"
        + "logout: document.cookie.split('; ').some(function (cookie) { return cookie.indexOf('logout=') === 0; })"
        + "};"
        + "})();";

    /**
     *  Check "Remember me" for the user
     */
    private static final String CHECK_REMEMBER_JS = "(function () {"
        + LOGIN_FORM_JS
        + "var remember = form ? form.querySelector('input[name=remember]') : null;"
        + "if (remember) { remember.checked = true; }"
        + "})();";

    /**
     *  Send the credentials typed by the user to the app when the login form is submitted (servers without persistent login tokens)
     */
    private static final String LISTEN_SUBMIT_JS = "(function () {"
        + LOGIN_FORM_JS
        + "if (!form || typeof " + JS_OBJECT + " === 'undefined' || form.dataset.motionuiListener) { return; }"
        + "form.dataset.motionuiListener = '1';"
        + "form.addEventListener('submit', function () {"
        + JS_OBJECT + ".postMessage(JSON.stringify({"
        + "username: form.querySelector('[name=username]').value,"
        + "password: form.querySelector('[name=password]').value"
        + "}));"
        + "});"
        + "})();";

    private WebView webView;
    private Instance instance;
    private CredentialStore credentialStore;
    private boolean isFullScreen = false;

    /**
     *  True when the login form of the server provides persistent login tokens ("Remember me"): the password is then never stored
     */
    private boolean serverHasLoginTokens = false;

    @Override
    protected void onCreate(Bundle savedInstanceState) {
        super.onCreate(savedInstanceState);
        setContentView(R.layout.activity_main);

        /**
         *  Retrieve the instance to open, from its Id
         */
        instance = new InstanceStore(this).get(getIntent().getStringExtra(Startup.EXTRA_INSTANCE_ID));

        if (instance == null) {
            finish();
            return;
        }

        credentialStore = new CredentialStore(this);

        /**
         *  Check that the app has the necessary permissions to access the storage
         *  This is required to download files (videos and images from motion)
         */
        checkAndRequestStoragePermissions();

        /**
         *  Retrieve WebView by its Id
         */
        webView = findViewById(R.id.motionUIWebView);

        WebSettings settings = webView.getSettings();

        /**
         *  Enable JavaScript
         */
        settings.setJavaScriptEnabled(true);
        settings.setDomStorageEnabled(true);

        /**
         *  Enable zoom but hide the controls (zoom buttons)
         */
        settings.setBuiltInZoomControls(true);
        settings.setDisplayZoomControls(false);
        settings.setSupportZoom(true);

        /**
         *  The WebView only displays the motion-UI web pages: no access to the device files
         */
        settings.setAllowFileAccess(false);
        settings.setAllowContentAccess(false);

        /**
         *  Use custom WebChromeClient to enable features like full-screen video
         */
        webView.setWebChromeClient(new FullScreenWebChromeClient(this, webView));

        /**
         *  Enable third-party cookies
         */
        CookieManager.getInstance().setAcceptThirdPartyCookies(webView, true);

        /**
         *  Receive the credentials typed in the login form (servers without persistent login tokens)
         */
        addCredentialsListener();

        /**
         *  Set a WebViewClient to open URL in the WebView
         */
        webView.setWebViewClient(new WebViewClient() {
            /**
             *  When page is finished loading
             */
            @Override
            public void onPageFinished(WebView view, String url) {
                /**
                 *  Write the cookies to the disk now: the WebView only does it periodically, the session and the persistent login token
                 *  ("Remember me") received at login would be lost if the app was killed in the meantime
                 */
                CookieManager.getInstance().flush();

                // Only the pages of the instance are trusted with the credentials
                if (instance.isSameOrigin(Uri.parse(url))) {
                    handleLoginPage(view);
                }
            }

            /**
             *  Open the pages of the instance in the WebView, and the other links in the default browser
             */
            @Override
            public boolean shouldOverrideUrlLoading(WebView view, WebResourceRequest request) {
                if (instance.isSameOrigin(request.getUrl()) || !request.isForMainFrame()) {
                    return false;
                }

                Intent intent = new Intent(Intent.ACTION_VIEW, request.getUrl());

                try {
                    startActivity(intent);
                } catch (ActivityNotFoundException e) {
                    Toast.makeText(view.getContext(), R.string.no_app_for_link, Toast.LENGTH_SHORT).show();
                }

                return true;
            }
        });

        /**
         *  Permit download of video files
         */
        webView.setDownloadListener(new DownloadListener() {
            @Override
            public void onDownloadStart(String url, String userAgent, String contentDisposition, String mimeType, long contentLength) {
                String fileName = "";

                /**
                 *  Try to extract the file name from the URL
                 *  The URL should contain the file name as a query parameter, like this: http://example.com/media/camera-1/xxxxx/myfile.mp4?filename=myfile.mp4
                 */
                try {
                    Uri uri = Uri.parse(url);
                    fileName = uri.getQueryParameter("filename");
                } catch (Exception e) {
                    // Notify the user that the download failed because the file name could not be extracted
                    Toast.makeText(getApplicationContext(), "Download failed: error while extracting file name from URL", Toast.LENGTH_LONG).show();
                }

                Log.d("Download", "Downloading file: " + fileName);

                // Check that the file name is not empty
                if (fileName == null || fileName.isEmpty()) {
                    // Notify the user that the download failed because the file name could not be extracted
                    Toast.makeText(getApplicationContext(), "Download failed: could not extract file name from URL", Toast.LENGTH_LONG).show();
                    return;
                }

                /**
                 *  Start the download
                 */
                DownloadManager.Request request = new DownloadManager.Request(Uri.parse(url));
                request.setMimeType(mimeType);
                String cookies = CookieManager.getInstance().getCookie(url);
                request.addRequestHeader("cookie", cookies);
                request.addRequestHeader("User-Agent", userAgent);
                request.setDescription("Downloading file...");
                request.setTitle(fileName);
                request.allowScanningByMediaScanner();
                request.setNotificationVisibility(DownloadManager.Request.VISIBILITY_VISIBLE_NOTIFY_COMPLETED);
                request.setDestinationInExternalPublicDir(Environment.DIRECTORY_DOWNLOADS, fileName);

                DownloadManager downloadManager = (DownloadManager) getSystemService(DOWNLOAD_SERVICE);
                downloadManager.enqueue(request);
            }
        });

        /**
         *  Load motionUI URL in the WebView
         *  Restore webview state if it was saved (e.g. when the device is rotated)
         *  Otherwise, load the URL
         */
        if (savedInstanceState != null) {
            webView.restoreState(savedInstanceState);
            isFullScreen = savedInstanceState.getBoolean("isFullScreen", false);
        } else {
            // Load the URL
            webView.loadUrl(instance.getUrl());
        }
    }

    /**
     *  Inject the JavaScript object JS_OBJECT in the pages of the instance origin only, to receive the credentials typed by the user
     *  Unlike addJavascriptInterface(), the object is not available to the pages of other origins and to the frames
     */
    private void addCredentialsListener() {
        if (!WebViewFeature.isFeatureSupported(WebViewFeature.WEB_MESSAGE_LISTENER)) {
            return;
        }

        try {
            WebViewCompat.addWebMessageListener(webView, JS_OBJECT, Collections.singleton(instance.getOrigin()), (view, message, sourceOrigin, isMainFrame, replyProxy) -> {
                if (!isMainFrame || serverHasLoginTokens || !instance.isSameOrigin(sourceOrigin) || message.getData() == null) {
                    return;
                }

                try {
                    JSONObject data = new JSONObject(message.getData());
                    String username = data.optString("username");
                    String password = data.optString("password");

                    if (!username.isEmpty() && !password.isEmpty()) {
                        credentialStore.save(instance, username, password);
                    }
                } catch (JSONException e) {
                    Log.w("motionUI", "Invalid message from the login form");
                }
            });
        } catch (IllegalArgumentException e) {
            // Origin not accepted as a rule: the credentials will not be stored, the user will log in himself
            Log.w("motionUI", "Could not listen to the login form");
        }
    }

    /**
     *  If the page is the login page of the instance:
     *  - if the server provides persistent login tokens ("Remember me"), check it for the user: the password is never stored
     *  - otherwise, log in with the stored credentials, and store the credentials typed by the user
     *  The automatic login is not done if the previous attempt failed, or if the user has logged out on purpose (the stored password is then forgotten)
     */
    private void handleLoginPage(WebView view) {
        view.evaluateJavascript(DETECT_LOGIN_JS, value -> {
            JSONObject login;

            try {
                login = new JSONObject(value);
            } catch (JSONException e) {
                // Not the login page ("null")
                return;
            }

            boolean autoLogin = !login.optBoolean("error") && !login.optBoolean("logout");
            CredentialStore.Credentials credentials = credentialStore.get(instance);

            serverHasLoginTokens = login.optBoolean("remember");

            if (serverHasLoginTokens) {
                // Credentials stored with an older server: use them one last time to get a token without asking the user, then forget them
                if (credentials != null) {
                    credentialStore.delete(instance.getId());
                }

                if (credentials != null && autoLogin) {
                    submitLoginForm(view, credentials);
                } else {
                    view.evaluateJavascript(CHECK_REMEMBER_JS, null);
                }

                return;
            }

            if (credentials != null && login.optBoolean("logout")) {
                // The user has logged out on purpose: forget the password, as the server does with its token (stored again at the next login)
                credentialStore.delete(instance.getId());
            } else if (credentials != null && autoLogin) {
                submitLoginForm(view, credentials);
            }

            view.evaluateJavascript(LISTEN_SUBMIT_JS, null);
        });
    }

    /**
     *  Fill in and submit the login form (and check "Remember me" if it exists)
     *  The credentials are passed as JSON strings, they can not break out of the JavaScript code whatever their characters
     */
    private void submitLoginForm(WebView view, CredentialStore.Credentials credentials) {
        view.evaluateJavascript("(function (username, password) {"
            + LOGIN_FORM_JS
            + "if (!form || form.dataset.motionuiSubmitted) { return; }"
            + "form.dataset.motionuiSubmitted = '1';"
            + "form.querySelector('[name=username]').value = username;"
            + "form.querySelector('[name=password]').value = password;"
            + "var remember = form.querySelector('input[name=remember]');"
            + "if (remember) { remember.checked = true; }"
            + "form.submit();"
            + "})(" + JSONObject.quote(credentials.username) + ", " + JSONObject.quote(credentials.password) + ");", null);
    }

    /**
     *  Back button: go back in the motion-UI pages history, then back to the instances list
     */
    @Override
    public boolean onKeyDown(int keyCode, KeyEvent event) {
        if (keyCode == KeyEvent.KEYCODE_BACK && this.webView != null && this.webView.canGoBack()) {
            this.webView.goBack();

            return true;
        }

        return super.onKeyDown(keyCode, event);
    }

    @Override
    protected void onSaveInstanceState(@NonNull Bundle outState) {
        super.onSaveInstanceState(outState);

        if (webView != null) {
            webView.saveState(outState);
            outState.putBoolean("isFullScreen", isFullScreen);
        }
    }

    /**
     *  Write the cookies to the disk before the app goes to the background, where it can be killed
     */
    @Override
    protected void onPause() {
        super.onPause();
        CookieManager.getInstance().flush();
    }

    @Override
    protected void onDestroy() {
        if (webView != null) {
            webView.destroy();
        }

        super.onDestroy();
    }

    @Override
    public void onConfigurationChanged(@NonNull Configuration newConfig) {
        super.onConfigurationChanged(newConfig);
    }

    public void setFullScreen(boolean isFullScreen) {
        this.isFullScreen = isFullScreen;
    }

    /**
     *  Check that the app has the necessary permissions to access the storage
     */
    private void checkAndRequestStoragePermissions() {
        // Android 13 and higher (minSdk 33): request specific media permissions
        if (ContextCompat.checkSelfPermission(this, Manifest.permission.READ_MEDIA_IMAGES) != PackageManager.PERMISSION_GRANTED ||
            ContextCompat.checkSelfPermission(this, Manifest.permission.READ_MEDIA_VIDEO) != PackageManager.PERMISSION_GRANTED ||
            ContextCompat.checkSelfPermission(this, Manifest.permission.READ_MEDIA_AUDIO) != PackageManager.PERMISSION_GRANTED) {

            ActivityCompat.requestPermissions(this,
                    new String[]{
                            Manifest.permission.READ_MEDIA_IMAGES,
                            Manifest.permission.READ_MEDIA_VIDEO,
                            Manifest.permission.READ_MEDIA_AUDIO
                    },
                    STORAGE_PERMISSION_REQUEST_CODE);
        }
    }

    /**
     *  This method is called after the user's response to the permissions
     */
    @Override
    public void onRequestPermissionsResult(int requestCode, @NonNull String[] permissions, @NonNull int[] grantResults) {
        super.onRequestPermissionsResult(requestCode, permissions, grantResults);
        if (requestCode == STORAGE_PERMISSION_REQUEST_CODE) {
            boolean allPermissionsGranted = true;
            for (int result : grantResults) {
                if (result != PackageManager.PERMISSION_GRANTED) {
                    allPermissionsGranted = false;
                    break;
                }
            }
            if (!allPermissionsGranted) {
                // One or more permissions were denied
                Toast.makeText(this, "Write permission is denied. You will not be able to download files.", Toast.LENGTH_LONG).show();
            }
        }
    }
}
