package com.dysa.audio;

import android.Manifest;
import android.content.Intent;
import android.content.pm.PackageManager;
import android.os.Build;
import android.os.Bundle;
import android.webkit.JavascriptInterface;
import android.webkit.WebView;

import androidx.core.app.ActivityCompat;
import androidx.core.content.ContextCompat;

import com.getcapacitor.BridgeActivity;

import org.json.JSONObject;

import java.lang.ref.WeakReference;

public class MainActivity extends BridgeActivity {
    public static boolean isAudioPlaying = false;
    private static WeakReference<MainActivity> instanceRef = new WeakReference<>(null);
    private volatile boolean isMediaPlaying = false;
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
            webView.addJavascriptInterface(new DysaNativeBridge(), "DysaNativeAudio");
        }
    }

    @Override
    public void onPause() {
        super.onPause();
        if (isMediaPlaying && getBridge() != null && getBridge().getWebView() != null) {
            WebView webView = getBridge().getWebView();
            webView.onResume();
            webView.resumeTimers();
        }
    }

    @Override
    public void onStop() {
        super.onStop();
        if (isMediaPlaying && getBridge() != null && getBridge().getWebView() != null) {
            WebView webView = getBridge().getWebView();
            webView.onResume();
            webView.resumeTimers();
        }
    }

    @Override
    public void onDestroy() {
        stopService(new Intent(this, DysaAudioService.class));
        super.onDestroy();
    }

    public static void dispatchRemoteCommand(String actionName) {
        MainActivity activity = instanceRef.get();
        if (activity == null || activity.getBridge() == null || activity.getBridge().getWebView() == null) {
            return;
        }
        activity.runOnUiThread(() -> {
            WebView webView = activity.getBridge().getWebView();
            if (webView != null) {
                webView.evaluateJavascript(
                    "window.dysaHandleRemoteCommand && window.dysaHandleRemoteCommand('" + actionName + "');",
                    null
                );
            }
        });
    }

    private void pushServiceUpdate(String title, String artist, String album, boolean playing, long durationMs, long positionMs, String artworkBase64) {
        isAudioPlaying = playing;
        isMediaPlaying = playing;
        if (!playing && !serviceStarted) {
            return;
        }
        serviceStarted = true;
        Intent intent = new Intent(MainActivity.this, DysaAudioService.class);
        intent.setAction(DysaAudioService.ACTION_UPDATE);
        intent.putExtra(DysaAudioService.EXTRA_TITLE, title);
        intent.putExtra(DysaAudioService.EXTRA_ARTIST, artist);
        intent.putExtra(DysaAudioService.EXTRA_ALBUM, album);
        intent.putExtra(DysaAudioService.EXTRA_IS_PLAYING, playing);
        intent.putExtra(DysaAudioService.EXTRA_DURATION_MS, durationMs);
        intent.putExtra(DysaAudioService.EXTRA_POSITION_MS, positionMs);
        if (artworkBase64 != null && !artworkBase64.isEmpty()) {
            intent.putExtra(DysaAudioService.EXTRA_ARTWORK_BASE64, artworkBase64);
        }
        if (playing) {
            ContextCompat.startForegroundService(MainActivity.this, intent);
        } else {
            startService(intent);
        }
    }

    private class DysaNativeBridge {
        @JavascriptInterface
        public void updateMediaState(String jsonPayload) {
            try {
                JSONObject obj = new JSONObject(jsonPayload);
                String title = obj.optString("title", "DYSA");
                String artist = obj.optString("artist", "Dynamic Yield Streaming Audio");
                String album = obj.optString("album", "DYSA");
                boolean playing = obj.optBoolean("isPlaying", false);
                long durationMs = obj.optLong("durationMs", -1L);
                long positionMs = obj.optLong("positionMs", 0L);
                String artworkBase64 = obj.optString("artworkBase64", "");
                pushServiceUpdate(title, artist, album, playing, durationMs, positionMs, artworkBase64);
            } catch (Exception ignored) {
            }
        }

        @JavascriptInterface
        public void updateState(String title, String artist, boolean playing) {
            pushServiceUpdate(title, artist, "DYSA", playing, -1L, 0L, "");
        }
    }
}
