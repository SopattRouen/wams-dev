<?php

use App\Http\Controllers\Report\CollectionReportController;
use App\Http\Controllers\Report\DebtReportController;
use Illuminate\Support\Facades\Route;

//::::::::::::::::::::::::::::::::::::::::::::::::::::::::::::::::::::::: REPORT ROUTES

// 🔒 view-collection-report
Route::get('/collection',                                   [CollectionReportController::class, 'collection'])->middleware('can:view-collection-report');

// 🔒 export-collection-report
Route::get('/collection/export',                            [CollectionReportController::class, 'export'])->middleware('can:export-collection-report');

// 🔒 view-debt-report
Route::get('/debt',                                         [DebtReportController::class, 'index'])->middleware('can:view-debt-report');

// 🔒 export-debt-report
Route::get('/debt/export',                                  [DebtReportController::class, 'export'])->middleware('can:export-debt-report');
