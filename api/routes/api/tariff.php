<?php

use App\Http\Controllers\Master\TariffController;
use Illuminate\Support\Facades\Route;

//::::::::::::::::::::::::::::::::::::::::::::::::::::::::::::::::::::::: TARIFF ROUTES

// 🔒 view-tariffs
Route::get('/',                                            [TariffController::class, 'index'])->middleware('can:view-tariffs');

// any signed-in user (select options)
Route::get('/options',                                     [TariffController::class, 'options']);

// 🔒 view-tariffs
Route::get('/{tariff}',                                    [TariffController::class, 'show'])->middleware('can:view-tariffs');

// 🔒 create-tariffs
Route::post('/',                                            [TariffController::class, 'store'])->middleware('can:create-tariffs');

// 🔒 edit-tariffs
Route::put('/{tariff}',                                    [TariffController::class, 'update'])->middleware('can:edit-tariffs');

// 🔒 toggle-tariffs
Route::put('/{tariff}/toggle-status',                      [TariffController::class, 'toggleStatus'])->middleware('can:toggle-tariffs');

// 🔒 delete-tariffs
Route::delete('/{tariff}',                                    [TariffController::class, 'destroy'])->middleware('can:delete-tariffs');
