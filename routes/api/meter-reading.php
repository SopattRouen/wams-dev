<?php

use App\Http\Controllers\Billing\MeterReadingController;
use Illuminate\Support\Facades\Route;

//::::::::::::::::::::::::::::::::::::::::::::::::::::::::::::::::::::::: METER READING ROUTES

// 🔒 view-meter-readings
Route::get('/',                                            [MeterReadingController::class, 'index'])->middleware('can:view-meter-readings');

// 🔒 view-meter-readings
Route::get('/previous',                                    [MeterReadingController::class, 'previous'])->middleware('can:view-meter-readings');

// 🔒 view-meter-readings
Route::get('/{meterReading}',                              [MeterReadingController::class, 'show'])->middleware('can:view-meter-readings');

// 🔒 create-meter-readings
Route::post('/',                                            [MeterReadingController::class, 'store'])->middleware('can:create-meter-readings');

// 🔒 edit-meter-readings
Route::post('/{meterReading}',                              [MeterReadingController::class, 'update'])->middleware('can:edit-meter-readings');

// 🔒 delete-meter-readings
Route::delete('/{meterReading}',                              [MeterReadingController::class, 'destroy'])->middleware('can:delete-meter-readings');
