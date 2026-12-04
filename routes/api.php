<?php

use App\Http\Controllers\Api\AttendanceApiController;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

Route::get('/user', function (Request $request) {
    return $request->user();
})->middleware('auth:sanctum');

Route::post('/v1/attendance/push', [AttendanceApiController::class, 'push'])
    ->name('api.v1.attendance.push');
