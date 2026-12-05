package app.motionui.android;

import androidx.appcompat.app.AppCompatActivity;
import android.content.Intent;
import android.os.Bundle;
import android.os.Handler;
import android.os.Looper;

public class SplashScreen extends AppCompatActivity {

    @Override
    protected void onCreate(Bundle savedInstanceState) {
        super.onCreate(savedInstanceState);
        setContentView(R.layout.activity_splash_screen);

        new Handler(Looper.getMainLooper()).postDelayed(new Runnable() {
            @Override
            public void run() {
                Intent intent = new Intent(SplashScreen.this, Startup.class);

                // Instance to open, when the app is launched from a launcher shortcut
                String instanceId = getIntent().getStringExtra(Startup.EXTRA_INSTANCE_ID);

                if (instanceId != null) {
                    intent.putExtra(Startup.EXTRA_INSTANCE_ID, instanceId);
                }

                startActivity(intent);
                finish();
            }
        }, 500);
    }
}
