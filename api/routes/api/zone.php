<?php

use App\Http\Controllers\Master\ZoneController;
use Illuminate\Support\Facades\Route;

//::::::::::::::::::::::::::::::::::::::::::::::::::::::::::::::::::::::: ZONE ROUTES

// 🔒 view-zones
Route::get('/',                                            [ZoneController::class, 'index'])->middleware('can:view-zones');

// any signed-in user (select options)
Route::get('/options',                                     [ZoneController::class, 'options']);

// 🔒 view-zones
Route::get('/{zone}',                                      [ZoneController::class, 'show'])->middleware('can:view-zones');

// 🔒 create-zones
Route::post('/',                                            [ZoneController::class, 'store'])->middleware('can:create-zones');

// 🔒 edit-zones
Route::put('/{zone}',                                      [ZoneController::class, 'update'])->middleware('can:edit-zones');

// 🔒 delete-zones
Route::delete('/{zone}',                                      [ZoneController::class, 'destroy'])->middleware('can:delete-zones');
