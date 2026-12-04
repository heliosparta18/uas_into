package com.dysa.audio;

import android.app.Notification;
import android.app.NotificationChannel;
import android.app.NotificationManager;
import android.app.PendingIntent;
import android.app.Service;
import android.content.BroadcastReceiver;
import android.content.Context;
import android.content.Intent;
import android.content.IntentFilter;
import android.content.pm.ServiceInfo;
import android.content.res.AssetFileDescriptor;
import android.graphics.Bitmap;
import android.graphics.BitmapFactory;
import android.graphics.Color;
import android.media.AudioAttributes;
import android.media.AudioDeviceCallback;
import android.media.AudioDeviceInfo;
import android.media.AudioManager;
import android.media.MediaPlayer;
import android.media.PlaybackParams;
import android.media.audiofx.BassBoost;
import android.media.audiofx.Equalizer;
import android.media.audiofx.LoudnessEnhancer;
import android.media.audiofx.PresetReverb;
import android.media.audiofx.Virtualizer;
import android.os.Build;
import android.os.Bundle;
import android.os.Handler;
import android.os.IBinder;
import android.os.Looper;
import android.os.PowerManager;
import android.os.SystemClock;
import android.support.v4.media.MediaMetadataCompat;
import android.support.v4.media.session.MediaSessionCompat;
import android.support.v4.media.session.PlaybackStateCompat;

import androidx.annotation.Nullable;
import androidx.core.app.NotificationCompat;
import androidx.core.graphics.ColorUtils;
import androidx.media.app.NotificationCompat.MediaStyle;
import androidx.media.session.MediaButtonReceiver;
import androidx.palette.graphics.Palette;

import org.json.JSONArray;

public class DysaMediaPlaybackService extends Service {
    public static final String CHANNEL_ID = "dysa_media_channel";
    public static final int NOTIFICATION_ID = 1001;

    public static final String ACTION_SYNC = "com.dysa.audio.ACTION_SYNC";
    public static final String ACTION_NATIVE_PLAY = "com.dysa.audio.ACTION_NATIVE_PLAY";
    public static final String ACTION_NATIVE_PAUSE = "com.dysa.audio.ACTION_NATIVE_PAUSE";
    public static final String ACTION_NATIVE_RESUME = "com.dysa.audio.ACTION_NATIVE_RESUME";
    public static final String ACTION_NATIVE_SEEK = "com.dysa.audio.ACTION_NATIVE_SEEK";
    public static final String ACTION_NATIVE_EQ = "com.dysa.audio.ACTION_NATIVE_EQ";
    public static final String ACTION_NATIVE_DSP = "com.dysa.audio.ACTION_NATIVE_DSP";
    public static final String ACTION_NATIVE_SLEEP = "com.dysa.audio.ACTION_NATIVE_SLEEP";
    public static final String ACTION_NATIVE_BT_PREF = "com.dysa.audio.ACTION_NATIVE_BT_PREF";
    public static final String ACTION_DYSA_SOUNDLAB = "com.dysa.audio.ACTION_DYSA_SOUNDLAB";
    public static final String ACTION_DYSA_LIKE = "com.dysa.audio.ACTION_DYSA_LIKE";
    public static final String ACTION_PLAY_PAUSE = "com.dysa.audio.ACTION_PLAY_PAUSE";
    public static final String ACTION_NEXT = "com.dysa.audio.ACTION_NEXT";
    public static final String ACTION_PREV = "com.dysa.audio.ACTION_PREV";
    public static final String ACTION_DYSA_REPEAT = "com.dysa.audio.ACTION_DYSA_REPEAT";

    public static final String EXTRA_TITLE = "title";
    public static final String EXTRA_ARTIST = "artist";
    public static final String EXTRA_ALBUM = "album";
    public static final String EXTRA_IS_PLAYING = "is_playing";
    public static final String EXTRA_IS_LIKED = "is_liked";
    public static final String EXTRA_REPEAT_MODE = "repeat_mode";
    public static final String EXTRA_EQ_PRESET = "eq_preset";
    public static final String EXTRA_DURATION_MS = "duration_ms";
    public static final String EXTRA_POSITION_MS = "position_ms";
    public static final String EXTRA_FILE_URL = "file_url";
    public static final String EXTRA_AUTOPLAY = "autoplay";
    public static final String EXTRA_EQ_BANDS = "eq_bands";
    public static final String EXTRA_DOMINANT_COLOR = "dominant_color_hex";
    public static final String EXTRA_SPEED = "speed";
    public static final String EXTRA_PITCH = "pitch";
    public static final String EXTRA_BASS_STRENGTH = "bass_strength";
    public static final String EXTRA_VIRT_STRENGTH = "virt_strength";
    public static final String EXTRA_REVERB_PRESET = "reverb_preset";
    public static final String EXTRA_SLEEP_MINUTES = "sleep_minutes";
    public static final String EXTRA_SLEEP_TRACKS = "sleep_tracks";
    public static final String EXTRA_BT_AUTOPLAY = "bt_autoplay";

    public static volatile Bitmap pendingArtworkBitmap = null;

    private MediaSessionCompat mediaSession;
    private PowerManager.WakeLock wakeLock;
    private AudioManager audioManager;
    private MediaPlayer nativePlayer;
    private Equalizer nativeEq;
    private LoudnessEnhancer loudnessEnhancer;
    private BassBoost bassBoost;
    private Virtualizer virtualizer;
    private PresetReverb presetReverb;
    private boolean playerPrepared = false;
    private boolean pendingAutoplay = false;
    private long pendingSeekMs = 0L;
    private float currentPlaybackSpeed = 1.0f;
    private float currentPlaybackPitch = 1.0f;
    private int currentBassStrength = 0;
    private int currentVirtStrength = 0;
    private short currentReverbPreset = 0;
    private int sleepTracksRemaining = 0;
    private boolean autoPlayOnBt = false;

    private final Handler tickerHandler = new Handler(Looper.getMainLooper());
    private final Runnable sleepRunnable = () -> {
        pauseNativePlayer();
        MainActivity.dispatchMediaCommand("pause", 0L);
    };
    private final Runnable tickerRunnable = new Runnable() {
        @Override
        public void run() {
            if (nativePlayer != null && playerPrepared) {
                try {
                    boolean playing = nativePlayer.isPlaying();
                    long pos = nativePlayer.getCurrentPosition();
                    long dur = Math.max(0L, nativePlayer.getDuration());
                    currentPositionMs = pos;
                    if (dur > 0) currentDurationMs = dur;
                    currentIsPlaying = playing;
                    MainActivity.isAudioPlaying = playing;
                    MainActivity.dispatchTimeSync(pos / 1000.0, dur / 1000.0, playing);
                    if (playing) {
                        tickerHandler.postDelayed(this, 250L);
                    }
                } catch (Exception ignored) {
                }
            }
        }
    };

    private final BroadcastReceiver noisyReceiver = new BroadcastReceiver() {
        @Override
        public void onReceive(Context context, Intent intent) {
            if (AudioManager.ACTION_AUDIO_BECOMING_NOISY.equals(intent.getAction()) && currentIsPlaying) {
                pauseNativePlayer();
            }
        }
    };

    private final AudioDeviceCallback audioDeviceCallback = Build.VERSION.SDK_INT >= Build.VERSION_CODES.M
        ? new AudioDeviceCallback() {
            @Override
            public void onAudioDevicesAdded(AudioDeviceInfo[] addedDevices) {
                if (!autoPlayOnBt || currentIsPlaying || addedDevices == null) return;
                for (AudioDeviceInfo dev : addedDevices) {
                    int type = dev.getType();
                    if (dev.isSink() && (type == AudioDeviceInfo.TYPE_BLUETOOTH_A2DP
                        || type == AudioDeviceInfo.TYPE_BLE_HEADSET
                        || type == AudioDeviceInfo.TYPE_WIRED_HEADSET
                        || type == AudioDeviceInfo.TYPE_WIRED_HEADPHONES
                        || type == AudioDeviceInfo.TYPE_USB_HEADSET)) {
                        resumeNativePlayer();
                        break;
                    }
                }
            }
        }
        : null;

    private String currentTitle = "DYSA";
    private String currentArtist = "Dynamic Yield Streaming Audio";
    private String currentAlbum = "DYSA Audio";
    private boolean currentIsPlaying = false;
    private boolean currentIsLiked = false;
    private String currentRepeatMode = "off";
    private String currentEqPreset = "Flat";
    private String currentEqBandsJson = "";
    private long currentDurationMs = 0L;
    private long currentPositionMs = 0L;
    private Bitmap currentArtworkBitmap = null;
    private int currentDominantColor = 0xFFE14B5A;

    @Override
    public void onCreate() {
        super.onCreate();
        createNotificationChannel();
        currentArtworkBitmap = BitmapFactory.decodeResource(getResources(), R.mipmap.ic_launcher);
        audioManager = (AudioManager) getSystemService(AUDIO_SERVICE);

        registerReceiver(noisyReceiver, new IntentFilter(AudioManager.ACTION_AUDIO_BECOMING_NOISY));
        if (Build.VERSION.SDK_INT >= Build.VERSION_CODES.M && audioManager != null && audioDeviceCallback != null) {
            audioManager.registerAudioDeviceCallback(audioDeviceCallback, tickerHandler);
        }

        mediaSession = new MediaSessionCompat(this, "DysaMediaSession");
        mediaSession.setFlags(
            MediaSessionCompat.FLAG_HANDLES_MEDIA_BUTTONS
                | MediaSessionCompat.FLAG_HANDLES_TRANSPORT_CONTROLS
        );
        mediaSession.setCallback(new MediaSessionCompat.Callback() {
            @Override
            public void onPlay() {
                resumeNativePlayer();
            }

            @Override
            public void onPause() {
                pauseNativePlayer();
            }

            @Override
            public void onSkipToNext() {
                MainActivity.dispatchMediaCommand("next", 0L);
            }

            @Override
            public void onSkipToPrevious() {
                MainActivity.dispatchMediaCommand("prev", 0L);
            }

            @Override
            public void onSeekTo(long pos) {
                seekNativePlayer(pos);
            }

            @Override
            public void onCustomAction(String action, Bundle extras) {
                if (ACTION_DYSA_SOUNDLAB.equals(action)) {
                    openSoundLabInActivity();
                } else if (ACTION_DYSA_LIKE.equals(action)) {
                    MainActivity.dispatchMediaCommand("like", 0L);
                } else if (ACTION_DYSA_REPEAT.equals(action)) {
                    MainActivity.dispatchMediaCommand("repeat", 0L);
                }
            }
        });
        mediaSession.setActive(true);

        PowerManager pm = (PowerManager) getSystemService(POWER_SERVICE);
        if (pm != null) {
            wakeLock = pm.newWakeLock(PowerManager.PARTIAL_WAKE_LOCK, "DYSA::MediaPlaybackWakeLock");
            wakeLock.setReferenceCounted(false);
        }
    }

    @Override
    public int onStartCommand(Intent intent, int flags, int startId) {
        if (intent != null) {
            MediaButtonReceiver.handleIntent(mediaSession, intent);
            String action = intent.getAction();

            if (ACTION_DYSA_SOUNDLAB.equals(action)) {
                openSoundLabInActivity();
                return START_STICKY;
            } else if (ACTION_DYSA_LIKE.equals(action)) {
                MainActivity.dispatchMediaCommand("like", 0L);
                return START_STICKY;
            } else if (ACTION_PLAY_PAUSE.equals(action)) {
                if (currentIsPlaying) pauseNativePlayer(); else resumeNativePlayer();
                return START_STICKY;
            } else if (ACTION_NEXT.equals(action)) {
                MainActivity.dispatchMediaCommand("next", 0L);
                return START_STICKY;
            } else if (ACTION_PREV.equals(action)) {
                MainActivity.dispatchMediaCommand("prev", 0L);
                return START_STICKY;
            } else if (ACTION_DYSA_REPEAT.equals(action)) {
                MainActivity.dispatchMediaCommand("repeat", 0L);
                return START_STICKY;
            } else if (ACTION_NATIVE_PLAY.equals(action)) {
                String fileUrl = intent.getStringExtra(EXTRA_FILE_URL);
                boolean autoplay = intent.getBooleanExtra(EXTRA_AUTOPLAY, true);
                long seekMs = Math.max(0L, intent.getLongExtra(EXTRA_POSITION_MS, 0L));
                startNativeFile(fileUrl, autoplay, seekMs);
            } else if (ACTION_NATIVE_PAUSE.equals(action)) {
                pauseNativePlayer();
            } else if (ACTION_NATIVE_RESUME.equals(action)) {
                resumeNativePlayer();
            } else if (ACTION_NATIVE_SEEK.equals(action)) {
                seekNativePlayer(Math.max(0L, intent.getLongExtra(EXTRA_POSITION_MS, 0L)));
            } else if (ACTION_NATIVE_EQ.equals(action)) {
                String eq = intent.getStringExtra(EXTRA_EQ_PRESET);
                if (eq != null) currentEqPreset = eq;
                String bands = intent.getStringExtra(EXTRA_EQ_BANDS);
                if (bands != null) currentEqBandsJson = bands;
                boolean isFlat = "Flat".equals(currentEqPreset) && (currentEqBandsJson == null || currentEqBandsJson.isEmpty());
                if (isFlat) {
                    if (nativeEq != null) {
                        try { nativeEq.release(); } catch (Exception ignored) {}
                        nativeEq = null;
                    }
                } else if (nativePlayer != null && playerPrepared) {
                    if (nativeEq == null) initHardwareEqualizer(nativePlayer.getAudioSessionId());
                    else applyHardwareEqualizer();
                }
            } else if (ACTION_NATIVE_DSP.equals(action)) {
                currentPlaybackSpeed = Math.max(0.5f, Math.min(1.5f, intent.getFloatExtra(EXTRA_SPEED, 1.0f)));
                currentPlaybackPitch = Math.max(0.5f, Math.min(1.5f, intent.getFloatExtra(EXTRA_PITCH, 1.0f)));
                currentBassStrength = Math.max(0, Math.min(1000, intent.getIntExtra(EXTRA_BASS_STRENGTH, 0)));
                currentVirtStrength = Math.max(0, Math.min(1000, intent.getIntExtra(EXTRA_VIRT_STRENGTH, 0)));
                currentReverbPreset = (short) Math.max(0, Math.min(6, intent.getIntExtra(EXTRA_REVERB_PRESET, 0)));
                applyNativeDspParams();
            } else if (ACTION_NATIVE_SLEEP.equals(action)) {
                int mins = intent.getIntExtra(EXTRA_SLEEP_MINUTES, 0);
                int trk = intent.getIntExtra(EXTRA_SLEEP_TRACKS, 0);
                tickerHandler.removeCallbacks(sleepRunnable);
                sleepTracksRemaining = trk;
                if (mins > 0) {
                    tickerHandler.postDelayed(sleepRunnable, mins * 60_000L);
                }
            } else if (ACTION_NATIVE_BT_PREF.equals(action)) {
                autoPlayOnBt = intent.getBooleanExtra(EXTRA_BT_AUTOPLAY, false);
            } else if (ACTION_SYNC.equals(action)) {
                String t = intent.getStringExtra(EXTRA_TITLE);
                String a = intent.getStringExtra(EXTRA_ARTIST);
                String alb = intent.getStringExtra(EXTRA_ALBUM);
                if (t != null && !t.isEmpty()) currentTitle = t;
                if (a != null && !a.isEmpty()) currentArtist = a;
                if (alb != null && !alb.isEmpty()) currentAlbum = alb;
                if (nativePlayer == null) {
                    currentIsPlaying = intent.getBooleanExtra(EXTRA_IS_PLAYING, false);
                    currentDurationMs = Math.max(0L, intent.getLongExtra(EXTRA_DURATION_MS, 0L));
                    currentPositionMs = Math.max(0L, intent.getLongExtra(EXTRA_POSITION_MS, 0L));
                }
                currentIsLiked = intent.getBooleanExtra(EXTRA_IS_LIKED, false);
                String rep = intent.getStringExtra(EXTRA_REPEAT_MODE);
                if (rep != null && !rep.isEmpty()) currentRepeatMode = rep;
                String eq = intent.getStringExtra(EXTRA_EQ_PRESET);
                if (eq != null && !eq.isEmpty()) currentEqPreset = eq;

                if (pendingArtworkBitmap != null) {
                    currentArtworkBitmap = pendingArtworkBitmap;
                }
                String dominantHex = intent.getStringExtra(EXTRA_DOMINANT_COLOR);
                currentDominantColor = extractDominantAccentColor(currentArtworkBitmap, dominantHex);
            }
        }

        syncWakeLockAndNotification();
        return START_STICKY;
    }

    private void startNativeFile(@Nullable String fileUrl, boolean autoplay, long seekMs) {
        if (fileUrl == null || fileUrl.isEmpty()) return;
        String assetPath = fileUrl.replaceFirst("^\\./", "");
        if (!assetPath.startsWith("public/")) {
            assetPath = "public/" + assetPath;
        }

        releaseNativePlayer();
        playerPrepared = false;
        pendingAutoplay = autoplay;
        pendingSeekMs = seekMs;

        try {
            AssetFileDescriptor afd = getAssets().openFd(assetPath);
            nativePlayer = new MediaPlayer();
            nativePlayer.setAudioAttributes(new AudioAttributes.Builder()
                .setUsage(AudioAttributes.USAGE_MEDIA)
                .setContentType(AudioAttributes.CONTENT_TYPE_MUSIC)
                .build());
            nativePlayer.setDataSource(afd.getFileDescriptor(), afd.getStartOffset(), afd.getLength());
            afd.close();

            nativePlayer.setOnPreparedListener(mp -> {
                playerPrepared = true;
                currentDurationMs = Math.max(0L, mp.getDuration());
                if (pendingSeekMs > 0 && pendingSeekMs < currentDurationMs) {
                    mp.seekTo((int) pendingSeekMs);
                    currentPositionMs = pendingSeekMs;
                } else {
                    currentPositionMs = 0L;
                }
                mp.setVolume(1.0f, 1.0f);
                try {
                    loudnessEnhancer = new LoudnessEnhancer(mp.getAudioSessionId());
                    loudnessEnhancer.setTargetGain(350);
                    loudnessEnhancer.setEnabled(true);
                } catch (Exception ignored) {
                    loudnessEnhancer = null;
                }
                boolean isFlat = "Flat".equals(currentEqPreset) && (currentEqBandsJson == null || currentEqBandsJson.isEmpty());
                if (!isFlat) {
                    initHardwareEqualizer(mp.getAudioSessionId());
                }
                if (pendingAutoplay) {
                    fadeVolume(mp, 0.0f, 1.0f, 180, null);
                    mp.start();
                    currentIsPlaying = true;
                    MainActivity.isAudioPlaying = true;
                    applyNativeDspParams();
                    startTicker();
                } else {
                    currentIsPlaying = false;
                    MainActivity.isAudioPlaying = false;
                    applyNativeDspParams();
                    MainActivity.dispatchTimeSync(currentPositionMs / 1000.0, currentDurationMs / 1000.0, false);
                }
                syncWakeLockAndNotification();
            });

            nativePlayer.setOnCompletionListener(mp -> {
                currentIsPlaying = false;
                MainActivity.isAudioPlaying = false;
                stopTicker();
                if (sleepTracksRemaining > 0) {
                    sleepTracksRemaining -= 1;
                    if (sleepTracksRemaining == 0) {
                        syncWakeLockAndNotification();
                        MainActivity.dispatchMediaCommand("pause", 0L);
                        return;
                    }
                }
                syncWakeLockAndNotification();
                MainActivity.dispatchTrackEnded();
            });

            nativePlayer.prepareAsync();
        } catch (Exception ignored) {
            currentIsPlaying = false;
            MainActivity.isAudioPlaying = false;
        }
    }

    private void fadeVolume(MediaPlayer mp, float from, float to, int durationMs, @Nullable Runnable onDone) {
        final int steps = 6;
        final int stepMs = Math.max(15, durationMs / steps);
        for (int i = 0; i <= steps; i++) {
            final float vol = from + (to - from) * (i / (float) steps);
            final boolean isLast = (i == steps);
            tickerHandler.postDelayed(() -> {
                try {
                    if (nativePlayer == mp && playerPrepared) {
                        mp.setVolume(vol, vol);
                    }
                } catch (Exception ignored) {}
                if (isLast && onDone != null) onDone.run();
            }, (long) i * stepMs);
        }
    }

    private void pauseNativePlayer() {
        final MediaPlayer mp = nativePlayer;
        currentIsPlaying = false;
        MainActivity.isAudioPlaying = false;
        stopTicker();
        if (mp != null && playerPrepared) {
            try {
                if (mp.isPlaying()) {
                    currentPositionMs = mp.getCurrentPosition();
                    fadeVolume(mp, 1.0f, 0.0f, 160, () -> {
                        try {
                            if (nativePlayer == mp && mp.isPlaying()) {
                                mp.pause();
                                mp.setVolume(1.0f, 1.0f);
                            }
                        } catch (Exception ignored) {}
                    });
                }
            } catch (Exception ignored) {}
        }
        MainActivity.dispatchTimeSync(currentPositionMs / 1000.0, currentDurationMs / 1000.0, false);
        syncWakeLockAndNotification();
    }

    private void resumeNativePlayer() {
        if (nativePlayer != null && playerPrepared) {
            try {
                nativePlayer.setVolume(0.0f, 0.0f);
                nativePlayer.start();
                fadeVolume(nativePlayer, 0.0f, 1.0f, 180, null);
                currentIsPlaying = true;
                MainActivity.isAudioPlaying = true;
                startTicker();
                syncWakeLockAndNotification();
                return;
            } catch (Exception ignored) {}
        }
        MainActivity.dispatchMediaCommand("play", 0L);
    }

    private void seekNativePlayer(long posMs) {
        if (nativePlayer != null && playerPrepared) {
            try {
                long clamped = Math.max(0L, Math.min(currentDurationMs > 0 ? currentDurationMs : posMs, posMs));
                nativePlayer.seekTo((int) clamped);
                currentPositionMs = clamped;
                MainActivity.dispatchTimeSync(clamped / 1000.0, currentDurationMs / 1000.0, currentIsPlaying);
                syncWakeLockAndNotification();
                return;
            } catch (Exception ignored) {}
        }
        MainActivity.dispatchMediaCommand("seek", posMs);
    }

    private void applyNativeDspParams() {
        if (nativePlayer == null || !playerPrepared) return;
        if (Build.VERSION.SDK_INT >= Build.VERSION_CODES.M) {
            try {
                boolean wasPlaying = nativePlayer.isPlaying();
                if (wasPlaying || Math.abs(currentPlaybackSpeed - 1.0f) > 0.01f || Math.abs(currentPlaybackPitch - 1.0f) > 0.01f) {
                    PlaybackParams pp = new PlaybackParams();
                    pp.setSpeed(currentPlaybackSpeed);
                    pp.setPitch(currentPlaybackPitch);
                    pp.setAudioFallbackMode(PlaybackParams.AUDIO_FALLBACK_MODE_DEFAULT);
                    nativePlayer.setPlaybackParams(pp);
                    if (!wasPlaying && nativePlayer.isPlaying()) {
                        nativePlayer.pause();
                    }
                }
            } catch (Exception ignored) {}
        }
        try {
            if (currentReverbPreset > 0) {
                if (presetReverb == null) presetReverb = new PresetReverb(0, nativePlayer.getAudioSessionId());
                presetReverb.setPreset(currentReverbPreset);
                presetReverb.setEnabled(true);
            } else if (presetReverb != null) {
                presetReverb.setEnabled(false);
            }
        } catch (Exception ignored) {}
        try {
            if (currentBassStrength > 0) {
                if (bassBoost == null) bassBoost = new BassBoost(0, nativePlayer.getAudioSessionId());
                bassBoost.setStrength((short) currentBassStrength);
                bassBoost.setEnabled(true);
            } else if (bassBoost != null) {
                bassBoost.setEnabled(false);
            }
        } catch (Exception ignored) {}
        try {
            if (currentVirtStrength > 0) {
                if (virtualizer == null) virtualizer = new Virtualizer(0, nativePlayer.getAudioSessionId());
                virtualizer.setStrength((short) currentVirtStrength);
                virtualizer.setEnabled(true);
            } else if (virtualizer != null) {
                virtualizer.setEnabled(false);
            }
        } catch (Exception ignored) {}
    }

    private void initHardwareEqualizer(int sessionId) {
        try {
            if (nativeEq != null) {
                nativeEq.release();
                nativeEq = null;
            }
            nativeEq = new Equalizer(0, sessionId);
            nativeEq.setEnabled(true);
            applyHardwareEqualizer();
        } catch (Exception ignored) {
            nativeEq = null;
        }
    }

    private void applyHardwareEqualizer() {
        if (nativeEq == null) return;
        try {
            boolean isFlat = "Flat".equals(currentEqPreset) && (currentEqBandsJson == null || currentEqBandsJson.isEmpty());
            nativeEq.setEnabled(!isFlat);
            if (isFlat) return;
            short bands = nativeEq.getNumberOfBands();
            short[] range = nativeEq.getBandLevelRange();
            if (bands <= 0 || range == null || range.length < 2) return;
            double[] gainsDb = resolveBandsDb(bands);
            for (short i = 0; i < bands; i++) {
                double db = i < gainsDb.length ? gainsDb[i] : 0.0;
                short millibels = (short) Math.max(range[0], Math.min(range[1], Math.round(db * 100.0)));
                nativeEq.setBandLevel(i, millibels);
            }
        } catch (Exception ignored) {}
    }

    private double[] resolveBandsDb(int bandCount) {
        if (currentEqBandsJson != null && !currentEqBandsJson.isEmpty()) {
            try {
                JSONArray arr = new JSONArray(currentEqBandsJson);
                double[] out = new double[bandCount];
                for (int i = 0; i < bandCount; i++) {
                    int srcIdx = Math.min(arr.length() - 1, (int) Math.floor((i * (double) arr.length()) / bandCount));
                    out[i] = arr.optDouble(srcIdx, 0.0);
                }
                return out;
            } catch (Exception ignored) {}
        }
        double[] base;
        switch (currentEqPreset) {
            case "Bass Boost": base = new double[]{5.5, 4.0, 1.0, 0.0, 1.5}; break;
            case "Vocal Booster": base = new double[]{-2.0, 0.5, 4.0, 4.5, 1.0}; break;
            case "Acoustic": base = new double[]{2.0, 1.0, 1.5, 2.5, 2.0}; break;
            case "Electronic": base = new double[]{4.5, 1.0, 0.5, 3.0, 4.5}; break;
            case "Late Night": base = new double[]{2.5, 0.0, 0.0, 1.5, 1.5}; break;
            default: base = new double[]{0.0, 0.0, 0.0, 0.0, 0.0}; break;
        }
        double[] out = new double[bandCount];
        for (int i = 0; i < bandCount; i++) {
            out[i] = base[Math.min(base.length - 1, i)];
        }
        return out;
    }

    private void startTicker() {
        tickerHandler.removeCallbacks(tickerRunnable);
        tickerHandler.post(tickerRunnable);
    }

    private void stopTicker() {
        tickerHandler.removeCallbacks(tickerRunnable);
    }

    private void releaseNativePlayer() {
        stopTicker();
        if (presetReverb != null) { try { presetReverb.release(); } catch (Exception ignored) {} presetReverb = null; }
        if (bassBoost != null) { try { bassBoost.release(); } catch (Exception ignored) {} bassBoost = null; }
        if (virtualizer != null) { try { virtualizer.release(); } catch (Exception ignored) {} virtualizer = null; }
        if (loudnessEnhancer != null) { try { loudnessEnhancer.release(); } catch (Exception ignored) {} loudnessEnhancer = null; }
        if (nativeEq != null) { try { nativeEq.release(); } catch (Exception ignored) {} nativeEq = null; }
        if (nativePlayer != null) { try { nativePlayer.reset(); nativePlayer.release(); } catch (Exception ignored) {} nativePlayer = null; }
    }

    private void syncWakeLockAndNotification() {
        if (currentIsPlaying) {
            if (wakeLock != null && !wakeLock.isHeld()) wakeLock.acquire();
        } else {
            if (wakeLock != null && wakeLock.isHeld()) wakeLock.release();
        }

        updateMediaSessionMetadata();
        updatePlaybackState();
        Notification notification = buildNotification();

        if (Build.VERSION.SDK_INT >= Build.VERSION_CODES.Q) {
            startForeground(NOTIFICATION_ID, notification, ServiceInfo.FOREGROUND_SERVICE_TYPE_MEDIA_PLAYBACK);
        } else {
            startForeground(NOTIFICATION_ID, notification);
        }

        if (!currentIsPlaying && Build.VERSION.SDK_INT >= Build.VERSION_CODES.N) {
            stopForeground(STOP_FOREGROUND_DETACH);
            NotificationManager nm = (NotificationManager) getSystemService(NOTIFICATION_SERVICE);
            if (nm != null) nm.notify(NOTIFICATION_ID, notification);
        }

        DysaAppWidgetProvider.updateAllWidgets(this, currentTitle, currentArtist, currentIsPlaying);
    }

    private void openSoundLabInActivity() {
        Intent openIntent = new Intent(this, MainActivity.class);
        openIntent.setAction(MainActivity.ACTION_OPEN_SOUNDLAB);
        openIntent.addFlags(Intent.FLAG_ACTIVITY_NEW_TASK | Intent.FLAG_ACTIVITY_SINGLE_TOP | Intent.FLAG_ACTIVITY_REORDER_TO_FRONT);
        startActivity(openIntent);
        MainActivity.dispatchMediaCommand("open_soundlab", 0L);
    }

    private int extractDominantAccentColor(@Nullable Bitmap bitmap, @Nullable String dominantColorHex) {
        int color = 0;
        if (dominantColorHex != null && !dominantColorHex.isEmpty()) {
            try { color = Color.parseColor(dominantColorHex); } catch (IllegalArgumentException ignored) { color = 0; }
        }
        if (color == 0 && bitmap != null) {
            Palette palette = Palette.from(bitmap).maximumColorCount(16).generate();
            color = palette.getVibrantColor(0);
            if (color == 0) color = palette.getLightVibrantColor(0);
            if (color == 0) color = palette.getDominantColor(0xFFE14B5A);
        }
        if (color == 0) color = 0xFFE14B5A;
        if (ColorUtils.calculateLuminance(color) < 0.12) color = ColorUtils.blendARGB(color, Color.WHITE, 0.35f);
        return color;
    }

    private void updateMediaSessionMetadata() {
        MediaMetadataCompat.Builder meta = new MediaMetadataCompat.Builder()
            .putString(MediaMetadataCompat.METADATA_KEY_TITLE, currentTitle)
            .putString(MediaMetadataCompat.METADATA_KEY_ARTIST, currentArtist)
            .putString(MediaMetadataCompat.METADATA_KEY_ALBUM, currentAlbum);
        if (currentDurationMs > 0) meta.putLong(MediaMetadataCompat.METADATA_KEY_DURATION, currentDurationMs);
        if (currentArtworkBitmap != null) {
            meta.putBitmap(MediaMetadataCompat.METADATA_KEY_ALBUM_ART, currentArtworkBitmap);
            meta.putBitmap(MediaMetadataCompat.METADATA_KEY_ART, currentArtworkBitmap);
            meta.putBitmap(MediaMetadataCompat.METADATA_KEY_DISPLAY_ICON, currentArtworkBitmap);
        }
        mediaSession.setMetadata(meta.build());
    }

    private void updatePlaybackState() {
        long actions = PlaybackStateCompat.ACTION_PLAY | PlaybackStateCompat.ACTION_PAUSE | PlaybackStateCompat.ACTION_PLAY_PAUSE
            | PlaybackStateCompat.ACTION_SKIP_TO_PREVIOUS | PlaybackStateCompat.ACTION_SKIP_TO_NEXT | PlaybackStateCompat.ACTION_SEEK_TO;
        int state = currentIsPlaying ? PlaybackStateCompat.STATE_PLAYING : PlaybackStateCompat.STATE_PAUSED;
        int likeIcon = currentIsLiked ? R.drawable.ic_media_like_checked : R.drawable.ic_media_like_outline;
        int repeatIcon = "all".equals(currentRepeatMode) ? R.drawable.ic_media_repeat_all : ("one".equals(currentRepeatMode) ? R.drawable.ic_media_repeat_one : R.drawable.ic_media_repeat_off);

        PlaybackStateCompat.Builder pb = new PlaybackStateCompat.Builder()
            .setActions(actions)
            .setState(state, currentPositionMs, currentIsPlaying ? currentPlaybackSpeed : 0.0f, SystemClock.elapsedRealtime())
            .addCustomAction(new PlaybackStateCompat.CustomAction.Builder(ACTION_DYSA_SOUNDLAB, "Sound Lab", R.drawable.ic_media_soundlab).build())
            .addCustomAction(new PlaybackStateCompat.CustomAction.Builder(ACTION_DYSA_LIKE, currentIsLiked ? "Disukai" : "Sukai", likeIcon).build())
            .addCustomAction(new PlaybackStateCompat.CustomAction.Builder(ACTION_DYSA_REPEAT, "Repeat", repeatIcon).build());
        mediaSession.setPlaybackState(pb.build());
    }

    private Notification buildNotification() {
        Intent openIntent = new Intent(this, MainActivity.class);
        openIntent.setFlags(Intent.FLAG_ACTIVITY_SINGLE_TOP | Intent.FLAG_ACTIVITY_CLEAR_TOP);
        PendingIntent contentIntent = PendingIntent.getActivity(this, 0, openIntent, PendingIntent.FLAG_IMMUTABLE | PendingIntent.FLAG_UPDATE_CURRENT);
        int likeIcon = currentIsLiked ? R.drawable.ic_media_like_checked : R.drawable.ic_media_like_outline;
        int playPauseIcon = currentIsPlaying ? R.drawable.ic_media_pause : R.drawable.ic_media_play;
        int repeatIcon = "all".equals(currentRepeatMode) ? R.drawable.ic_media_repeat_all : ("one".equals(currentRepeatMode) ? R.drawable.ic_media_repeat_one : R.drawable.ic_media_repeat_off);

        NotificationCompat.Builder builder = new NotificationCompat.Builder(this, CHANNEL_ID)
            .setSmallIcon(R.drawable.ic_stat_dysa)
            .setContentTitle(currentTitle)
            .setContentText(currentArtist)
            .setSubText("EQ: " + currentEqPreset)
            .setContentIntent(contentIntent)
            .setOngoing(currentIsPlaying)
            .setCategory(NotificationCompat.CATEGORY_TRANSPORT)
            .setColor(currentDominantColor)
            .setColorized(true)
            .setVisibility(NotificationCompat.VISIBILITY_PUBLIC)
            .addAction(R.drawable.ic_media_soundlab, "Sound Lab", serviceActionIntent(ACTION_DYSA_SOUNDLAB, 1))
            .addAction(likeIcon, currentIsLiked ? "Disukai" : "Sukai", serviceActionIntent(ACTION_DYSA_LIKE, 2))
            .addAction(playPauseIcon, currentIsPlaying ? "Pause" : "Play", serviceActionIntent(ACTION_PLAY_PAUSE, 3))
            .addAction(R.drawable.ic_media_next, "Next", serviceActionIntent(ACTION_NEXT, 4))
            .addAction(repeatIcon, "Repeat", serviceActionIntent(ACTION_DYSA_REPEAT, 5))
            .setStyle(new MediaStyle().setMediaSession(mediaSession.getSessionToken()).setShowActionsInCompactView(1, 2, 3));
        if (currentArtworkBitmap != null) builder.setLargeIcon(currentArtworkBitmap);
        return builder.build();
    }

    private PendingIntent serviceActionIntent(String action, int requestCode) {
        Intent intent = new Intent(this, DysaMediaPlaybackService.class);
        intent.setAction(action);
        return PendingIntent.getService(this, requestCode, intent, PendingIntent.FLAG_IMMUTABLE | PendingIntent.FLAG_UPDATE_CURRENT);
    }

    private void createNotificationChannel() {
        if (Build.VERSION.SDK_INT >= Build.VERSION_CODES.O) {
            NotificationChannel channel = new NotificationChannel(CHANNEL_ID, "DYSA Audio Playback", NotificationManager.IMPORTANCE_LOW);
            channel.setDescription("Kontrol pemutaran musik DYSA di latar belakang");
            channel.setShowBadge(false);
            channel.setLockscreenVisibility(NotificationCompat.VISIBILITY_PUBLIC);
            NotificationManager nm = (NotificationManager) getSystemService(NOTIFICATION_SERVICE);
            if (nm != null) nm.createNotificationChannel(channel);
        }
    }

    @Override
    public void onDestroy() {
        tickerHandler.removeCallbacks(sleepRunnable);
        try { unregisterReceiver(noisyReceiver); } catch (Exception ignored) {}
        if (Build.VERSION.SDK_INT >= Build.VERSION_CODES.M && audioManager != null && audioDeviceCallback != null) {
            try { audioManager.unregisterAudioDeviceCallback(audioDeviceCallback); } catch (Exception ignored) {}
        }
        releaseNativePlayer();
        if (wakeLock != null && wakeLock.isHeld()) wakeLock.release();
        if (mediaSession != null) mediaSession.release();
        super.onDestroy();
    }

    @Nullable
    @Override
    public IBinder onBind(Intent intent) {
        return null;
    }
}
