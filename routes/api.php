<?php

use App\Http\Controllers\Api\AuthController;
use App\Http\Controllers\Api\CityController;
use App\Http\Controllers\Api\DistrictController;
use App\Http\Controllers\Api\ProvinceController;
use Illuminate\Support\Facades\Route;

// Autentikasi (Modul 11)
Route::prefix('auth')->group(function () {
    Route::post('login', [AuthController::class, 'login']);
    Route::post('refresh', [AuthController::class, 'refresh']);

    Route::middleware('auth:api')->group(function () {
        Route::get('me', [AuthController::class, 'me']);
        Route::post('logout', [AuthController::class, 'logout']);
    });
});

// Semua endpoint wilayah wajib auth:api (termasuk route berjenjang)
Route::middleware('auth:api')->group(function () {

    // Membaca: semua yang login
    Route::apiResource('provinces', ProvinceController::class)->only(['index', 'show']);
    Route::apiResource('cities', CityController::class)->only(['index', 'show']);
    Route::apiResource('districts', DistrictController::class)->only(['index', 'show']);
    Route::get('provinces/{province}/cities', [CityController::class, 'byProvince']);
    Route::get('cities/{city}/districts', [DistrictController::class, 'byCity']);

    // Menulis province: khusus admin
    Route::apiResource('provinces', ProvinceController::class)
        ->except(['index', 'show'])
        ->middleware('can:manage-provinces');

    // Menulis city dan district: admin dan operator
    Route::apiResource('cities', CityController::class)
        ->except(['index', 'show'])
        ->middleware('can:manage-regions');
    Route::apiResource('districts', DistrictController::class)
        ->except(['index', 'show'])
        ->middleware('can:manage-regions');

    // Restore: khusus admin
    Route::middleware('can:restore-regions')->group(function () {
        Route::post('cities/{id}/restore', [CityController::class, 'restore']);
        Route::post('districts/{id}/restore', [DistrictController::class, 'restore']);
    });
});