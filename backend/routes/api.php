<?php

use Illuminate\Support\Facades\Route;

Route::middleware('auth.jwt')->group(function () {
    require __DIR__ . '/machinery.php';
    require __DIR__ . '/maintenance.php';
    require __DIR__ . '/downtime.php';
});

require __DIR__ . '/user.php';
