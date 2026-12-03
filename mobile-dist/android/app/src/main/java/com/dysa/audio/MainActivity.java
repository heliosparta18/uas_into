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

import java.lang.ref.WeakReference;

public class MainActivity extends BridgeActivity {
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

    public static void dispatchMediaAction(String actionName) {
        MainActivity activity = instanceRef.get();
        if (activity == null || activity.getBridge() == null || activity.getBridge().getWebView() == null) {
            return;
        }
        activity.runOnUiThread(() -> {
            WebView webView = activity.getBridge().getWebView();
            if (webView != null) {
                webView.evaluateJavascript("window.__DYSA_MEDIA__ && window.__DYSA_MEDIA__." + actionName + " && window.__DYSA_MEDIA__." + actionName + "();", null);
            }
        });
    }

    private class DysaNativeBridge {
        @JavascriptInterface
        public void updateState(String title, String artist, boolean playing) {
            isMediaPlaying = playing;
            if (!playing && !serviceStarted) {
                return;
            }
            serviceStarted = true;
            Intent intent = new Intent(MainActivity.this, DysaAudioService.class);
            intent.setAction(DysaAudioService.ACTION_UPDATE);
            intent.putExtra(DysaAudioService.EXTRA_TITLE, title);
            intent.putExtra(DysaAudioService.EXTRA_ARTIST, artist);
            intent.putExtra(DysaAudioService.EXTRA_IS_PLAYING, playing);
            if (playing) {
                ContextCompat.startForegroundService(MainActivity.this, intent);
            } else {
                startService(intent);
            }
        }
    }
}
