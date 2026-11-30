<?php

use App\Http\Controllers\Api\IlacSorguController;
use Illuminate\Support\Facades\Route;

// Harici uygulamalar için salt-okunur ilaç sorgusu (Bearer anahtar gerekir).
Route::prefix('v1')->middleware(['ilac-api', 'throttle:60,1'])->group(function () {
    Route::post('/ilac-sorgu', IlacSorguController::class);
});
