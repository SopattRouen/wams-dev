<?php

use App\Http\Controllers\Master\CompanySettingController;
use Illuminate\Support\Facades\Route;

//::::::::::::::::::::::::::::::::::::::::::::::::::::::::::::::::::::::: COMPANY SETTING ROUTES

// 🔒 view-company-setting
Route::get('/',                                            [CompanySettingController::class, 'show'])->middleware('can:view-company-setting');

// 🔒 edit-company-setting
Route::post('/',                                            [CompanySettingController::class, 'update'])->middleware('can:edit-company-setting');
