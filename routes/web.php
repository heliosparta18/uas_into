<?php

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    $databaseConnected = false;

    try {
        DB::connection()->getPdo();
        $databaseConnected = true;
    } catch (Throwable) {
        $databaseConnected = false;
    }

    return view('welcome', [
        'appName' => config('app.name', 'Task Management API'),
        'environment' => app()->environment(),
        'laravelVersion' => app()->version(),
        'phpVersion' => PHP_VERSION,
        'databaseConnected' => $databaseConnected,
    ]);
});
