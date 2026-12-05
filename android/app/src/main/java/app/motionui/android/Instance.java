package app.motionui.android;

import android.net.Uri;

import org.json.JSONException;
import org.json.JSONObject;

import java.util.Locale;
import java.util.UUID;

/**
 *  A motion-UI server (instance) saved in the app
 */
public class Instance {
    private final String id;
    private String name;
    private String url;

    Instance(String id, String name, String url) {
        this.id = id;
        this.name = name;
        this.url = url;
    }

    /**
     *  Create a new instance with a random Id
     */
    static Instance create(String name, String url) {
        return new Instance(UUID.randomUUID().toString(), name, url);
    }

    public String getId() {
        return id;
    }

    public String getName() {
        return name;
    }

    public String getUrl() {
        return url;
    }

    void setName(String name) {
        this.name = name;
    }

    void setUrl(String url) {
        this.url = url;
    }

    /**
     *  Return the name to display: the name given by the user, or the host of the URL
     */
    public String getDisplayName() {
        if (name != null && !name.trim().isEmpty()) {
            return name.trim();
        }

        String host = Uri.parse(url).getHost();

        return host != null ? host : url;
    }

    /**
     *  Return the origin of the instance (scheme://host[:port])
     *  Only the pages of this origin are trusted: they are the only ones opened in the app and the only ones that can receive or send
     *  the user credentials
     */
    public String getOrigin() {
        return origin(Uri.parse(url));
    }

    /**
     *  Return true if the specified URI belongs to this instance (same origin)
     */
    public boolean isSameOrigin(Uri uri) {
        String origin = origin(uri);

        return origin != null && origin.equals(getOrigin());
    }

    /**
     *  Return the origin of an URI (scheme://host[:port], without the default port), or null if it is not a http(s) URI
     */
    static String origin(Uri uri) {
        if (uri == null || uri.getScheme() == null || uri.getHost() == null || uri.getHost().isEmpty()) {
            return null;
        }

        String scheme = uri.getScheme().toLowerCase(Locale.ROOT);
        int port = uri.getPort();

        if (!scheme.equals("http") && !scheme.equals("https")) {
            return null;
        }

        if ((scheme.equals("http") && port == 80) || (scheme.equals("https") && port == 443)) {
            port = -1;
        }

        return scheme + "://" + uri.getHost().toLowerCase(Locale.ROOT) + (port != -1 ? ":" + port : "");
    }

    /**
     *  Check the specified URL
     *  Return the Id of the error message to display, or 0 if the URL is valid
     */
    static int validateUrl(String url) {
        if (url == null || url.isEmpty()) {
            return R.string.error_url_required;
        }

        if (!url.startsWith("http://") && !url.startsWith("https://")) {
            return R.string.error_url_scheme;
        }

        if (origin(Uri.parse(url)) == null) {
            return R.string.error_url_invalid;
        }

        return 0;
    }

    JSONObject toJson() throws JSONException {
        JSONObject json = new JSONObject();
        json.put("id", id);
        json.put("name", name);
        json.put("url", url);

        return json;
    }

    static Instance fromJson(JSONObject json) throws JSONException {
        return new Instance(json.getString("id"), json.optString("name", ""), json.getString("url"));
    }
}
