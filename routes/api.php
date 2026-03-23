<?php

use App\Http\Controllers\Auth\LoginController;
use App\Http\Controllers\Auth\LogoutController;
use App\Http\Controllers\Auth\RegisterController;
use App\Http\Controllers\ProductController;
use App\Http\Controllers\DeviceController;
use App\Http\Controllers\DeviceLogController;
use App\Http\Controllers\BatchController;
use App\Http\Controllers\ExperimentController;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

Route::get('/user', function (Request $request) {
    return $request->user();
})->middleware('auth:sanctum');

Route::post('/register', RegisterController::class);
Route::post('/login', LoginController::class);
Route::post('/logout', LogoutController::class)->middleware('auth:sanctum');

Route::apiResource('products', ProductController::class)->middleware('auth:sanctum');
Route::post('products/{id}/calibrate', [ProductController::class, 'calibrate'])->middleware('auth:sanctum');
Route::apiResource('devices', DeviceController::class)->middleware('auth:sanctum');
Route::apiResource('device-logs', DeviceLogController::class)->middleware('auth:sanctum');
Route::apiResource('batches', BatchController::class)->middleware('auth:sanctum');
Route::put('batches/{id}/mark-unfit', [BatchController::class, 'markAsUnfit'])->middleware('auth:sanctum');
Route::apiResource('experiments', ExperimentController::class)->middleware('auth:sanctum');
Route::get('devices/{deviceId}/logs', [DeviceLogController::class, 'indexByDevice'])->middleware('auth:sanctum');
