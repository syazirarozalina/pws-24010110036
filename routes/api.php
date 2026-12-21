<?php

use App\Http\Controllers\Api\AuthController;
use App\Http\Controllers\Api\CityController;
use App\Http\Controllers\Api\DistrictController;
use App\Http\Controllers\Api\ProvinceController;
use Illuminate\Support\Facades\Route;

// Auth (Modul 11)
Route::prefix('auth')->group(function () {
    Route::post('login', [AuthController::class, 'login']);

    Route::middleware('auth:api')->group(function () {
        Route::get('me', [AuthController::class, 'me']);
        Route::post('logout', [AuthController::class, 'logout']);
        Route::post('refresh', [AuthController::class, 'refresh']);
    });
});

// Semua endpoint wilayah wajib auth:api (termasuk route berjenjang)
Route::middleware('auth:api')->group(function () {
    // GET: admin, operator, user -> 200 (tanpa token -> 401)
    Route::get('provinces', [ProvinceController::class, 'index']);
    Route::get('provinces/{province}', [ProvinceController::class, 'show']);

    Route::get('cities', [CityController::class, 'index']);
    Route::get('cities/{city}', [CityController::class, 'show']);
    Route::get('provinces/{province}/cities', [CityController::class, 'byProvince']);

    Route::get('districts', [DistrictController::class, 'index']);
    Route::get('districts/{district}', [DistrictController::class, 'show']);
    Route::get('cities/{city}/districts', [DistrictController::class, 'byCity']);

    // Mutasi provinces -> khusus admin (Gate Modul 11)
    Route::middleware('can:manage-provinces')->group(function () {
        Route::post('provinces', [ProvinceController::class, 'store']);
        Route::match(['put', 'patch'], 'provinces/{province}', [ProvinceController::class, 'update']);
        Route::delete('provinces/{province}', [ProvinceController::class, 'destroy']);
    });

    // Mutasi cities & districts -> admin & operator
    Route::middleware('can:manage-regions')->group(function () {
        Route::post('cities', [CityController::class, 'store']);
        Route::match(['put', 'patch'], 'cities/{city}', [CityController::class, 'update']);
        Route::delete('cities/{city}', [CityController::class, 'destroy']);

        Route::post('districts', [DistrictController::class, 'store']);
        Route::match(['put', 'patch'], 'districts/{district}', [DistrictController::class, 'update']);
        Route::delete('districts/{district}', [DistrictController::class, 'destroy']);
    });

    // Restore cities & districts -> khusus admin
    Route::middleware('can:restore-regions')->group(function () {
        Route::post('cities/{id}/restore', [CityController::class, 'restore']);
        Route::post('districts/{id}/restore', [DistrictController::class, 'restore']);
    });
});