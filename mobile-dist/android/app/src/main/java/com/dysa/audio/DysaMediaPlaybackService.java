package com.dysa.audio;

import android.app.Notification;
import android.app.NotificationChannel;
import android.app.NotificationManager;
import android.app.PendingIntent;
import android.app.Service;
import android.content.Intent;
import android.content.pm.ServiceInfo;
import android.graphics.Bitmap;
import android.graphics.BitmapFactory;
import android.graphics.Color;
import android.media.AudioAttributes;
import android.media.AudioFocusRequest;
import android.media.AudioManager;
import android.os.Build;
import android.os.Bundle;
import android.os.IBinder;
import android.os.PowerManager;
import android.os.SystemClock;
import android.support.v4.media.MediaMetadataCompat;
import android.support.v4.media.session.MediaSessionCompat;
import android.support.v4.media.session.PlaybackStateCompat;
import android.util.Base64;

import androidx.annotation.Nullable;
import androidx.core.app.NotificationCompat;
import androidx.core.graphics.ColorUtils;
import androidx.media.app.NotificationCompat.MediaStyle;
import androidx.media.session.MediaButtonReceiver;
import androidx.palette.graphics.Palette;

public class DysaMediaPlaybackService extends Service {
    public static final String CHANNEL_ID = "dysa_media_channel";
    public static final int NOTIFICATION_ID = 1001;

    public static final String ACTION_SYNC = "com.dysa.audio.ACTION_SYNC";
    public static final String ACTION_DYSA_SOUNDLAB = "com.dysa.audio.ACTION_DYSA_SOUNDLAB";
    public static final String ACTION_DYSA_LIKE = "com.dysa.audio.ACTION_DYSA_LIKE";
    public static final String ACTION_PLAY_PAUSE = "com.dysa.audio.ACTION_PLAY_PAUSE";
    public static final String ACTION_NEXT = "com.dysa.audio.ACTION_NEXT";
    public static final String ACTION_DYSA_REPEAT = "com.dysa.audio.ACTION_DYSA_REPEAT";

    public static final String EXTRA_TITLE = "title";
    public static final String EXTRA_ARTIST = "artist";
    public static final String EXTRA_ALBUM = "album";
    public static final String EXTRA_IS_PLAYING = "is_playing";
    public static final String EXTRA_IS_LIKED = "is_liked";
    public static final String EXTRA_REPEAT_MODE = "repeat_mode";
    public static final String EXTRA_DURATION_MS = "duration_ms";
    public static final String EXTRA_POSITION_MS = "position_ms";
    public static final String EXTRA_ARTWORK_BASE64 = "artwork_base64";
    public static final String EXTRA_DOMINANT_COLOR = "dominant_color_hex";

    public static volatile Bitmap pendingArtworkBitmap = null;

    private MediaSessionCompat mediaSession;
    private PowerManager.WakeLock wakeLock;
    private AudioManager audioManager;
    private AudioFocusRequest audioFocusRequest;
    private boolean pausedByAudioFocus = false;

    private String currentTitle = "DYSA";
    private String currentArtist = "Dynamic Yield Streaming Audio";
    private String currentAlbum = "DYSA Audio";
    private boolean currentIsPlaying = false;
    private boolean currentIsLiked = false;
    private String currentRepeatMode = "off";
    private long currentDurationMs = 0L;
    private long currentPositionMs = 0L;
    private Bitmap currentArtworkBitmap = null;
    private int currentDominantColor = 0xFFE14B5A;

    private final AudioManager.OnAudioFocusChangeListener focusChangeListener = focusChange -> {
        if (focusChange == AudioManager.AUDIOFOCUS_LOSS_TRANSIENT || focusChange == AudioManager.AUDIOFOCUS_LOSS_TRANSIENT_CAN_DUCK) {
            if (currentIsPlaying) {
                pausedByAudioFocus = true;
                MainActivity.dispatchMediaCommand("pause", 0L);
            }
        } else if (focusChange == AudioManager.AUDIOFOCUS_GAIN) {
            if (pausedByAudioFocus) {
                pausedByAudioFocus = false;
                MainActivity.dispatchMediaCommand("play", 0L);
            }
        } else if (focusChange == AudioManager.AUDIOFOCUS_LOSS) {
            pausedByAudioFocus = false;
            if (currentIsPlaying) {
                MainActivity.dispatchMediaCommand("pause", 0L);
            }
        }
    };

    @Override
    public void onCreate() {
        super.onCreate();
        createNotificationChannel();
        currentArtworkBitmap = BitmapFactory.decodeResource(getResources(), R.mipmap.ic_launcher);
        audioManager = (AudioManager) getSystemService(AUDIO_SERVICE);

        mediaSession = new MediaSessionCompat(this, "DysaMediaSession");
        mediaSession.setFlags(
            MediaSessionCompat.FLAG_HANDLES_MEDIA_BUTTONS
                | MediaSessionCompat.FLAG_HANDLES_TRANSPORT_CONTROLS
        );
        mediaSession.setCallback(new MediaSessionCompat.Callback() {
            @Override
            public void onPlay() {
                MainActivity.dispatchMediaCommand("play", 0L);
            }

            @Override
            public void onPause() {
                MainActivity.dispatchMediaCommand("pause", 0L);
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
                MainActivity.dispatchMediaCommand("seek", pos);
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
                MainActivity.dispatchMediaCommand(currentIsPlaying ? "pause" : "play", 0L);
                return START_STICKY;
            } else if (ACTION_NEXT.equals(action)) {
                MainActivity.dispatchMediaCommand("next", 0L);
                return START_STICKY;
            } else if (ACTION_DYSA_REPEAT.equals(action)) {
                MainActivity.dispatchMediaCommand("repeat", 0L);
                return START_STICKY;
            } else if (ACTION_SYNC.equals(action)) {
                String t = intent.getStringExtra(EXTRA_TITLE);
                String a = intent.getStringExtra(EXTRA_ARTIST);
                String alb = intent.getStringExtra(EXTRA_ALBUM);
                if (t != null && !t.isEmpty()) currentTitle = t;
                if (a != null && !a.isEmpty()) currentArtist = a;
                if (alb != null && !alb.isEmpty()) currentAlbum = alb;
                currentIsPlaying = intent.getBooleanExtra(EXTRA_IS_PLAYING, false);
                currentIsLiked = intent.getBooleanExtra(EXTRA_IS_LIKED, false);
                String rep = intent.getStringExtra(EXTRA_REPEAT_MODE);
                if (rep != null && !rep.isEmpty()) currentRepeatMode = rep;
                currentDurationMs = Math.max(0L, intent.getLongExtra(EXTRA_DURATION_MS, 0L));
                currentPositionMs = Math.max(0L, intent.getLongExtra(EXTRA_POSITION_MS, 0L));

                if (pendingArtworkBitmap != null) {
                    currentArtworkBitmap = pendingArtworkBitmap;
                } else {
                    String b64 = intent.getStringExtra(EXTRA_ARTWORK_BASE64);
                    Bitmap decoded = decodeArtworkBitmap(b64);
                    if (decoded != null) {
                        currentArtworkBitmap = decoded;
                    } else if (currentArtworkBitmap == null) {
                        currentArtworkBitmap = BitmapFactory.decodeResource(getResources(), R.mipmap.ic_launcher);
                    }
                }

                String dominantHex = intent.getStringExtra(EXTRA_DOMINANT_COLOR);
                currentDominantColor = extractDominantAccentColor(currentArtworkBitmap, dominantHex);
            }
        }

        if (currentIsPlaying) {
            requestAudioFocus();
            if (wakeLock != null && !wakeLock.isHeld()) {
                wakeLock.acquire();
            }
        } else {
            if (wakeLock != null && wakeLock.isHeld()) {
                wakeLock.release();
            }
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
            if (nm != null) {
                nm.notify(NOTIFICATION_ID, notification);
            }
        }

        return START_STICKY;
    }

    private void openSoundLabInActivity() {
        Intent openIntent = new Intent(this, MainActivity.class);
        openIntent.setAction(MainActivity.ACTION_OPEN_SOUNDLAB);
        openIntent.addFlags(Intent.FLAG_ACTIVITY_NEW_TASK | Intent.FLAG_ACTIVITY_SINGLE_TOP | Intent.FLAG_ACTIVITY_REORDER_TO_FRONT);
        startActivity(openIntent);
        MainActivity.dispatchMediaCommand("open_soundlab", 0L);
    }

    private void requestAudioFocus() {
        if (audioManager == null) return;
        if (Build.VERSION.SDK_INT >= Build.VERSION_CODES.O) {
            if (audioFocusRequest == null) {
                AudioAttributes attrs = new AudioAttributes.Builder()
                    .setUsage(AudioAttributes.USAGE_MEDIA)
                    .setContentType(AudioAttributes.CONTENT_TYPE_MUSIC)
                    .build();
                audioFocusRequest = new AudioFocusRequest.Builder(AudioManager.AUDIOFOCUS_GAIN)
                    .setAudioAttributes(attrs)
                    .setAcceptsDelayedFocusGain(true)
                    .setOnAudioFocusChangeListener(focusChangeListener)
                    .build();
            }
            audioManager.requestAudioFocus(audioFocusRequest);
        } else {
            audioManager.requestAudioFocus(focusChangeListener, AudioManager.STREAM_MUSIC, AudioManager.AUDIOFOCUS_GAIN);
        }
    }

    private void abandonAudioFocus() {
        if (audioManager == null) return;
        if (Build.VERSION.SDK_INT >= Build.VERSION_CODES.O && audioFocusRequest != null) {
            audioManager.abandonAudioFocusRequest(audioFocusRequest);
        } else {
            audioManager.abandonAudioFocus(focusChangeListener);
        }
    }

    private Bitmap decodeArtworkBitmap(@Nullable String rawBase64) {
        if (rawBase64 == null || rawBase64.isEmpty()) {
            return null;
        }
        try {
            String clean = rawBase64;
            int commaIdx = clean.indexOf(',');
            if (commaIdx >= 0) {
                clean = clean.substring(commaIdx + 1);
            }
            byte[] bytes = Base64.decode(clean, Base64.DEFAULT);
            return BitmapFactory.decodeByteArray(bytes, 0, bytes.length);
        } catch (Exception ignored) {
            return null;
        }
    }

    private int extractDominantAccentColor(@Nullable Bitmap bitmap, @Nullable String dominantColorHex) {
        int color = 0;
        if (dominantColorHex != null && !dominantColorHex.isEmpty()) {
            try {
                color = Color.parseColor(dominantColorHex);
            } catch (IllegalArgumentException ignored) {
                color = 0;
            }
        }
        if (color == 0 && bitmap != null) {
            Palette palette = Palette.from(bitmap).maximumColorCount(16).generate();
            color = palette.getVibrantColor(0);
            if (color == 0) {
                color = palette.getLightVibrantColor(0);
            }
            if (color == 0) {
                color = palette.getDominantColor(0xFFE14B5A);
            }
        }
        if (color == 0) {
            color = 0xFFE14B5A;
        }
        if (ColorUtils.calculateLuminance(color) < 0.12) {
            color = ColorUtils.blendARGB(color, Color.WHITE, 0.35f);
        }
        return color;
    }

    private void updateMediaSessionMetadata() {
        MediaMetadataCompat.Builder meta = new MediaMetadataCompat.Builder()
            .putString(MediaMetadataCompat.METADATA_KEY_TITLE, currentTitle)
            .putString(MediaMetadataCompat.METADATA_KEY_ARTIST, currentArtist)
            .putString(MediaMetadataCompat.METADATA_KEY_ALBUM, currentAlbum);

        if (currentDurationMs > 0) {
            meta.putLong(MediaMetadataCompat.METADATA_KEY_DURATION, currentDurationMs);
        }
        if (currentArtworkBitmap != null) {
            meta.putBitmap(MediaMetadataCompat.METADATA_KEY_ALBUM_ART, currentArtworkBitmap);
            meta.putBitmap(MediaMetadataCompat.METADATA_KEY_ART, currentArtworkBitmap);
            meta.putBitmap(MediaMetadataCompat.METADATA_KEY_DISPLAY_ICON, currentArtworkBitmap);
        }
        mediaSession.setMetadata(meta.build());
    }

    private void updatePlaybackState() {
        long actions = PlaybackStateCompat.ACTION_PLAY
            | PlaybackStateCompat.ACTION_PAUSE
            | PlaybackStateCompat.ACTION_PLAY_PAUSE
            | PlaybackStateCompat.ACTION_SKIP_TO_PREVIOUS
            | PlaybackStateCompat.ACTION_SKIP_TO_NEXT
            | PlaybackStateCompat.ACTION_SEEK_TO;

        int state = currentIsPlaying
            ? PlaybackStateCompat.STATE_PLAYING
            : PlaybackStateCompat.STATE_PAUSED;

        int likeIcon = currentIsLiked ? R.drawable.ic_media_like_checked : R.drawable.ic_media_like_outline;
        String likeLabel = currentIsLiked ? "Disukai" : "Sukai";

        int repeatIcon = R.drawable.ic_media_repeat_off;
        if ("all".equals(currentRepeatMode)) {
            repeatIcon = R.drawable.ic_media_repeat_all;
        } else if ("one".equals(currentRepeatMode)) {
            repeatIcon = R.drawable.ic_media_repeat_one;
        }

        PlaybackStateCompat.Builder pb = new PlaybackStateCompat.Builder()
            .setActions(actions)
            .setState(state, currentPositionMs, currentIsPlaying ? 1.0f : 0.0f, SystemClock.elapsedRealtime())
            .addCustomAction(new PlaybackStateCompat.CustomAction.Builder(
                ACTION_DYSA_SOUNDLAB,
                "Sound Lab",
                R.drawable.ic_media_soundlab
            ).build())
            .addCustomAction(new PlaybackStateCompat.CustomAction.Builder(
                ACTION_DYSA_LIKE,
                likeLabel,
                likeIcon
            ).build())
            .addCustomAction(new PlaybackStateCompat.CustomAction.Builder(
                ACTION_DYSA_REPEAT,
                "Repeat",
                repeatIcon
            ).build());

        mediaSession.setPlaybackState(pb.build());
    }

    private Notification buildNotification() {
        Intent openIntent = new Intent(this, MainActivity.class);
        openIntent.setFlags(Intent.FLAG_ACTIVITY_SINGLE_TOP | Intent.FLAG_ACTIVITY_CLEAR_TOP);
        PendingIntent contentIntent = PendingIntent.getActivity(
            this,
            0,
            openIntent,
            PendingIntent.FLAG_IMMUTABLE | PendingIntent.FLAG_UPDATE_CURRENT
        );

        PendingIntent soundLabIntent = serviceActionIntent(ACTION_DYSA_SOUNDLAB, 1);
        PendingIntent likeIntent = serviceActionIntent(ACTION_DYSA_LIKE, 2);
        PendingIntent playPauseIntent = serviceActionIntent(ACTION_PLAY_PAUSE, 3);
        PendingIntent nextIntent = serviceActionIntent(ACTION_NEXT, 4);
        PendingIntent repeatIntent = serviceActionIntent(ACTION_DYSA_REPEAT, 5);

        int likeIcon = currentIsLiked ? R.drawable.ic_media_like_checked : R.drawable.ic_media_like_outline;
        int playPauseIcon = currentIsPlaying ? R.drawable.ic_media_pause : R.drawable.ic_media_play;
        int repeatIcon = R.drawable.ic_media_repeat_off;
        if ("all".equals(currentRepeatMode)) {
            repeatIcon = R.drawable.ic_media_repeat_all;
        } else if ("one".equals(currentRepeatMode)) {
            repeatIcon = R.drawable.ic_media_repeat_one;
        }

        NotificationCompat.Builder builder = new NotificationCompat.Builder(this, CHANNEL_ID)
            .setSmallIcon(R.drawable.ic_stat_dysa)
            .setContentTitle(currentTitle)
            .setContentText(currentArtist)
            .setSubText(currentAlbum)
            .setContentIntent(contentIntent)
            .setOngoing(currentIsPlaying)
            .setCategory(NotificationCompat.CATEGORY_TRANSPORT)
            .setColor(currentDominantColor)
            .setColorized(true)
            .setVisibility(NotificationCompat.VISIBILITY_PUBLIC)
            .addAction(R.drawable.ic_media_soundlab, "Sound Lab", soundLabIntent)
            .addAction(likeIcon, currentIsLiked ? "Disukai" : "Sukai", likeIntent)
            .addAction(playPauseIcon, currentIsPlaying ? "Pause" : "Play", playPauseIntent)
            .addAction(R.drawable.ic_media_next, "Next", nextIntent)
            .addAction(repeatIcon, "Repeat", repeatIntent)
            .setStyle(new MediaStyle()
                .setMediaSession(mediaSession.getSessionToken())
                .setShowActionsInCompactView(1, 2, 3));

        if (currentArtworkBitmap != null) {
            builder.setLargeIcon(currentArtworkBitmap);
        }

        return builder.build();
    }

    private PendingIntent serviceActionIntent(String action, int requestCode) {
        Intent intent = new Intent(this, DysaMediaPlaybackService.class);
        intent.setAction(action);
        return PendingIntent.getService(
            this,
            requestCode,
            intent,
            PendingIntent.FLAG_IMMUTABLE | PendingIntent.FLAG_UPDATE_CURRENT
        );
    }

    private void createNotificationChannel() {
        if (Build.VERSION.SDK_INT >= Build.VERSION_CODES.O) {
            NotificationChannel channel = new NotificationChannel(
                CHANNEL_ID,
                "DYSA Audio Playback",
                NotificationManager.IMPORTANCE_LOW
            );
            channel.setDescription("Kontrol pemutaran musik DYSA di latar belakang");
            channel.setShowBadge(false);
            channel.setLockscreenVisibility(NotificationCompat.VISIBILITY_PUBLIC);
            NotificationManager nm = (NotificationManager) getSystemService(NOTIFICATION_SERVICE);
            if (nm != null) {
                nm.createNotificationChannel(channel);
            }
        }
    }

    @Override
    public void onDestroy() {
        abandonAudioFocus();
        if (wakeLock != null && wakeLock.isHeld()) {
            wakeLock.release();
        }
        if (mediaSession != null) {
            mediaSession.release();
        }
        super.onDestroy();
    }

    @Nullable
    @Override
    public IBinder onBind(Intent intent) {
        return null;
    }
}
