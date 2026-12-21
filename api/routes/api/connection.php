<?php

use App\Http\Controllers\Customer\ConnectionController;
use Illuminate\Support\Facades\Route;

//::::::::::::::::::::::::::::::::::::::::::::::::::::::::::::::::::::::: CONNECTION ROUTES

// 🔒 view-connections
Route::get('/',                                            [ConnectionController::class, 'index'])->middleware('can:view-connections');

// any signed-in user (select options)
Route::get('/options',                                     [ConnectionController::class, 'options']);

// 🔒 view-connections
Route::get('/{connection}',                                [ConnectionController::class, 'show'])->middleware('can:view-connections');

// 🔒 create-connections
Route::post('/',                                            [ConnectionController::class, 'store'])->middleware('can:create-connections');

// 🔒 edit-connections
Route::put('/{connection}',                                [ConnectionController::class, 'update'])->middleware('can:edit-connections');

// 🔒 delete-connections
Route::delete('/{connection}',                                [ConnectionController::class, 'destroy'])->middleware('can:delete-connections');
