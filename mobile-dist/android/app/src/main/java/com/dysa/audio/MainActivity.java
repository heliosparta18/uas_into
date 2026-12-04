package com.dysa.audio;

import android.Manifest;
import android.content.Intent;
import android.content.pm.PackageManager;
import android.graphics.Bitmap;
import android.graphics.BitmapFactory;
import android.os.Build;
import android.os.Bundle;
import android.util.Base64;
import android.view.View;
import android.webkit.JavascriptInterface;
import android.webkit.WebView;

import androidx.core.app.ActivityCompat;
import androidx.core.content.ContextCompat;

import com.getcapacitor.BridgeActivity;

import org.json.JSONObject;

import java.lang.ref.WeakReference;

public class MainActivity extends BridgeActivity {
    public static final String ACTION_OPEN_SOUNDLAB = "com.dysa.audio.ACTION_OPEN_SOUNDLAB";
    public static boolean isAudioPlaying = false;
    private static WeakReference<MainActivity> instanceRef = new WeakReference<>(null);
    private boolean serviceStarted = false;

    @Override
    protected void onCreate(Bundle savedInstanceState) {
        super.onCreate(savedInstanceState);
        instanceRef = new WeakReference<>(this);

        if (Build.VERSION.SDK_INT >= Build.VERSION_CODES.TIRAMISU) {
            if (ContextCompat.checkSelfPermission(this, Manifest.permission.POST_NOTIFICATIONS)
                    != PackageManager.PERMISSION_GRANTED) {
                ActivityCompat.requestPermissions(this, new String[]{Manifest.permission.POST_NOTIFICATIONS}, 101);
            }
        }

        if (getBridge() != null && getBridge().getWebView() != null) {
            WebView webView = getBridge().getWebView();
            webView.getSettings().setMediaPlaybackRequiresUserGesture(false);
            webView.addJavascriptInterface(new DysaMediaBridge(), "DysaMediaBridge");
        }
    }

    @Override
    protected void onNewIntent(Intent intent) {
        super.onNewIntent(intent);
        setIntent(intent);
        if (intent != null && ACTION_OPEN_SOUNDLAB.equals(intent.getAction())) {
            dispatchMediaCommand("open_soundlab", 0L);
        }
    }

    @Override
    public void onPause() {
        super.onPause();
        if (isAudioPlaying && getBridge() != null && getBridge().getWebView() != null) {
            WebView webView = getBridge().getWebView();
            webView.onResume();
            webView.resumeTimers();
            webView.dispatchWindowVisibilityChanged(View.VISIBLE);
        }
    }

    @Override
    public void onStop() {
        super.onStop();
        if (isAudioPlaying && getBridge() != null && getBridge().getWebView() != null) {
            WebView webView = getBridge().getWebView();
            webView.onResume();
            webView.resumeTimers();
            webView.dispatchWindowVisibilityChanged(View.VISIBLE);
        }
    }

    @Override
    public void onDestroy() {
        stopService(new Intent(this, DysaMediaPlaybackService.class));
        super.onDestroy();
    }

    public static void dispatchMediaCommand(String actionName, long value) {
        MainActivity activity = instanceRef.get();
        if (activity == null || activity.getBridge() == null || activity.getBridge().getWebView() == null) {
            return;
        }
        activity.runOnUiThread(() -> {
            WebView webView = activity.getBridge().getWebView();
            if (webView != null) {
                webView.evaluateJavascript(
                    "window.dysaNativeMediaControl && window.dysaNativeMediaControl('" + actionName + "', " + value + ");",
                    null
                );
            }
        });
    }

    public static void dispatchTimeSync(double posSec, double durSec, boolean isPlaying) {
        MainActivity activity = instanceRef.get();
        if (activity == null || activity.getBridge() == null || activity.getBridge().getWebView() == null) {
            return;
        }
        activity.runOnUiThread(() -> {
            WebView webView = activity.getBridge().getWebView();
            if (webView != null) {
                webView.evaluateJavascript(
                    "window.dysaNativeSyncTime && window.dysaNativeSyncTime(" + posSec + ", " + durSec + ", " + isPlaying + ");",
                    null
                );
            }
        });
    }

    public static void dispatchTrackEnded() {
        MainActivity activity = instanceRef.get();
        if (activity == null || activity.getBridge() == null || activity.getBridge().getWebView() == null) {
            return;
        }
        activity.runOnUiThread(() -> {
            WebView webView = activity.getBridge().getWebView();
            if (webView != null) {
                webView.evaluateJavascript("window.dysaNativeTrackEnded && window.dysaNativeTrackEnded();", null);
            }
        });
    }

    private void pushServiceSync(
        String title,
        String artist,
        String album,
        boolean playing,
        boolean liked,
        String repeatMode,
        String eqPreset,
        long durationMs,
        long positionMs,
        String artworkBase64,
        String dominantColorHex
    ) {
        isAudioPlaying = playing;
        if (!playing && !serviceStarted) {
            return;
        }
        serviceStarted = true;
        Intent intent = new Intent(MainActivity.this, DysaMediaPlaybackService.class);
        intent.setAction(DysaMediaPlaybackService.ACTION_SYNC);
        intent.putExtra(DysaMediaPlaybackService.EXTRA_TITLE, title);
        intent.putExtra(DysaMediaPlaybackService.EXTRA_ARTIST, artist);
        intent.putExtra(DysaMediaPlaybackService.EXTRA_ALBUM, album);
        intent.putExtra(DysaMediaPlaybackService.EXTRA_IS_PLAYING, playing);
        intent.putExtra(DysaMediaPlaybackService.EXTRA_IS_LIKED, liked);
        intent.putExtra(DysaMediaPlaybackService.EXTRA_REPEAT_MODE, repeatMode);
        intent.putExtra(DysaMediaPlaybackService.EXTRA_EQ_PRESET, eqPreset);
        intent.putExtra(DysaMediaPlaybackService.EXTRA_DURATION_MS, durationMs);
        intent.putExtra(DysaMediaPlaybackService.EXTRA_POSITION_MS, positionMs);
        if (artworkBase64 != null && !artworkBase64.isEmpty()) {
            try {
                String clean = artworkBase64;
                int commaIdx = clean.indexOf(',');
                if (commaIdx >= 0) {
                    clean = clean.substring(commaIdx + 1);
                }
                byte[] bytes = Base64.decode(clean, Base64.DEFAULT);
                Bitmap bmp = BitmapFactory.decodeByteArray(bytes, 0, bytes.length);
                if (bmp != null) {
                    DysaMediaPlaybackService.pendingArtworkBitmap = bmp;
                }
            } catch (Exception ignored) {
            }
        }
        if (dominantColorHex != null && !dominantColorHex.isEmpty()) {
            intent.putExtra(DysaMediaPlaybackService.EXTRA_DOMINANT_COLOR, dominantColorHex);
        }
        if (playing) {
            ContextCompat.startForegroundService(MainActivity.this, intent);
        } else {
            startService(intent);
        }
    }

    private class DysaMediaBridge {
        @JavascriptInterface
        public void playNative(String fileUrl, boolean autoplay, long positionMs) {
            isAudioPlaying = autoplay;
            serviceStarted = true;
            Intent intent = new Intent(MainActivity.this, DysaMediaPlaybackService.class);
            intent.setAction(DysaMediaPlaybackService.ACTION_NATIVE_PLAY);
            intent.putExtra(DysaMediaPlaybackService.EXTRA_FILE_URL, fileUrl);
            intent.putExtra(DysaMediaPlaybackService.EXTRA_AUTOPLAY, autoplay);
            intent.putExtra(DysaMediaPlaybackService.EXTRA_POSITION_MS, positionMs);
            ContextCompat.startForegroundService(MainActivity.this, intent);
        }

        @JavascriptInterface
        public void pauseNative() {
            isAudioPlaying = false;
            Intent intent = new Intent(MainActivity.this, DysaMediaPlaybackService.class);
            intent.setAction(DysaMediaPlaybackService.ACTION_NATIVE_PAUSE);
            startService(intent);
        }

        @JavascriptInterface
        public void resumeNative() {
            isAudioPlaying = true;
            Intent intent = new Intent(MainActivity.this, DysaMediaPlaybackService.class);
            intent.setAction(DysaMediaPlaybackService.ACTION_NATIVE_RESUME);
            ContextCompat.startForegroundService(MainActivity.this, intent);
        }

        @JavascriptInterface
        public void seekNative(long positionMs) {
            Intent intent = new Intent(MainActivity.this, DysaMediaPlaybackService.class);
            intent.setAction(DysaMediaPlaybackService.ACTION_NATIVE_SEEK);
            intent.putExtra(DysaMediaPlaybackService.EXTRA_POSITION_MS, positionMs);
            startService(intent);
        }

        @JavascriptInterface
        public void setEqNative(String preset, String bandsJson) {
            Intent intent = new Intent(MainActivity.this, DysaMediaPlaybackService.class);
            intent.setAction(DysaMediaPlaybackService.ACTION_NATIVE_EQ);
            intent.putExtra(DysaMediaPlaybackService.EXTRA_EQ_PRESET, preset);
            intent.putExtra(DysaMediaPlaybackService.EXTRA_EQ_BANDS, bandsJson);
            startService(intent);
        }

        @JavascriptInterface
        public void setDspNative(float speed, float pitch, int bassStrength, int virtStrength, int reverbPreset) {
            Intent intent = new Intent(MainActivity.this, DysaMediaPlaybackService.class);
            intent.setAction(DysaMediaPlaybackService.ACTION_NATIVE_DSP);
            intent.putExtra(DysaMediaPlaybackService.EXTRA_SPEED, speed);
            intent.putExtra(DysaMediaPlaybackService.EXTRA_PITCH, pitch);
            intent.putExtra(DysaMediaPlaybackService.EXTRA_BASS_STRENGTH, bassStrength);
            intent.putExtra(DysaMediaPlaybackService.EXTRA_VIRT_STRENGTH, virtStrength);
            intent.putExtra(DysaMediaPlaybackService.EXTRA_REVERB_PRESET, reverbPreset);
            startService(intent);
        }

        @JavascriptInterface
        public void setSleepTimerNative(int minutes, int tracks) {
            Intent intent = new Intent(MainActivity.this, DysaMediaPlaybackService.class);
            intent.setAction(DysaMediaPlaybackService.ACTION_NATIVE_SLEEP);
            intent.putExtra(DysaMediaPlaybackService.EXTRA_SLEEP_MINUTES, minutes);
            intent.putExtra(DysaMediaPlaybackService.EXTRA_SLEEP_TRACKS, tracks);
            startService(intent);
        }

        @JavascriptInterface
        public void setBtAutoPlayNative(boolean enabled) {
            Intent intent = new Intent(MainActivity.this, DysaMediaPlaybackService.class);
            intent.setAction(DysaMediaPlaybackService.ACTION_NATIVE_BT_PREF);
            intent.putExtra(DysaMediaPlaybackService.EXTRA_BT_AUTOPLAY, enabled);
            startService(intent);
        }

        @JavascriptInterface
        public void syncState(String jsonPayload) {
            try {
                JSONObject obj = new JSONObject(jsonPayload);
                String title = obj.optString("title", "DYSA");
                String artist = obj.optString("artist", "Dynamic Yield Streaming Audio");
                String album = obj.optString("album", "DYSA Audio");
                boolean playing = obj.optBoolean("isPlaying", false);
                boolean liked = obj.optBoolean("isLiked", false);
                String repeatMode = obj.optString("repeatMode", "off");
                String eqPreset = obj.optString("eqPreset", "Flat");
                long durationMs = obj.optLong("durationMs", 0L);
                long positionMs = obj.optLong("positionMs", 0L);
                String artworkBase64 = obj.optString("artworkBase64", "");
                String dominantColorHex = obj.optString("dominantColorHex", "");
                pushServiceSync(title, artist, album, playing, liked, repeatMode, eqPreset, durationMs, positionMs, artworkBase64, dominantColorHex);
            } catch (Exception ignored) {
            }
        }
    }
}
