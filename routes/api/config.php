<?php

use App\Http\Controllers\Setting\ConfigController;
use Illuminate\Support\Facades\Route;

// ::::::::::::::::::::::::::::::::::::::::::::::::::::::::::::::::::::::: CONFIG MANAGEMENT

// GET
Route::get('/', [ConfigController::class, 'globalSetting']);

// UPDATE — general settings
Route::put('/app-config', [ConfigController::class, 'updateApp'])->middleware('can:view-config-setting');
Route::put('/app-datetime', [ConfigController::class, 'updateDatetimeFormat'])->middleware('can:view-config-setting');
Route::put('/app-font', [ConfigController::class, 'updateFont'])->middleware('can:view-config-setting');

// UPDATE — root user & import
Route::put('/root-user', [ConfigController::class, 'updateRootUserConfig'])->middleware('can:view-config-setting');
Route::put('/import-excluded-tables', [ConfigController::class, 'updateImportExcludedTables'])->middleware('can:view-config-setting');
Route::put('/import-order', [ConfigController::class, 'updateImportOrder'])->middleware('can:view-config-setting');
