<?php

use App\Http\Controllers\Customer\MeterController;
use Illuminate\Support\Facades\Route;

//::::::::::::::::::::::::::::::::::::::::::::::::::::::::::::::::::::::: METER ROUTES

// 🔒 view-meters
Route::get('/',                                            [MeterController::class, 'index'])->middleware('can:view-meters');

// any signed-in user (select options)
Route::get('/options',                                     [MeterController::class, 'options']);

// 🔒 view-meters
Route::get('/{meter}',                                     [MeterController::class, 'show'])->middleware('can:view-meters');

// 🔒 create-meters
Route::post('/',                                            [MeterController::class, 'store'])->middleware('can:create-meters');

// 🔒 edit-meters
Route::put('/{meter}',                                     [MeterController::class, 'update'])->middleware('can:edit-meters');

// 🔒 delete-meters
Route::delete('/{meter}',                                     [MeterController::class, 'destroy'])->middleware('can:delete-meters');
