package com.dysa.audio;

import android.app.PendingIntent;
import android.appwidget.AppWidgetManager;
import android.appwidget.AppWidgetProvider;
import android.content.ComponentName;
import android.content.Context;
import android.content.Intent;
import android.widget.RemoteViews;

public class DysaAppWidgetProvider extends AppWidgetProvider {
    @Override
    public void onUpdate(Context context, AppWidgetManager appWidgetManager, int[] appWidgetIds) {
        updateAllWidgets(context, "DYSA", "Dynamic Yield Streaming Audio", false);
    }

    public static void updateAllWidgets(Context context, String title, String artist, boolean isPlaying) {
        AppWidgetManager manager = AppWidgetManager.getInstance(context);
        int[] ids = manager.getAppWidgetIds(new ComponentName(context, DysaAppWidgetProvider.class));
        if (ids == null || ids.length == 0) return;

        RemoteViews views = new RemoteViews(context.getPackageName(), R.layout.widget_dysa);
        views.setTextViewText(R.id.widget_title, title);
        views.setTextViewText(R.id.widget_artist, artist);
        views.setImageViewResource(R.id.widget_play_pause, isPlaying ? R.drawable.ic_media_pause : R.drawable.ic_media_play);

        Intent openIntent = new Intent(context, MainActivity.class);
        PendingIntent openPending = PendingIntent.getActivity(context, 10, openIntent, PendingIntent.FLAG_IMMUTABLE | PendingIntent.FLAG_UPDATE_CURRENT);
        views.setOnClickPendingIntent(R.id.widget_root, openPending);

        views.setOnClickPendingIntent(R.id.widget_prev, servicePending(context, DysaMediaPlaybackService.ACTION_PREV, 11));
        views.setOnClickPendingIntent(R.id.widget_play_pause, servicePending(context, DysaMediaPlaybackService.ACTION_PLAY_PAUSE, 12));
        views.setOnClickPendingIntent(R.id.widget_next, servicePending(context, DysaMediaPlaybackService.ACTION_NEXT, 13));

        for (int id : ids) {
            manager.updateAppWidget(id, views);
        }
    }

    private static PendingIntent servicePending(Context context, String action, int req) {
        Intent i = new Intent(context, DysaMediaPlaybackService.class);
        i.setAction(action);
        return PendingIntent.getService(context, req, i, PendingIntent.FLAG_IMMUTABLE | PendingIntent.FLAG_UPDATE_CURRENT);
    }
}
