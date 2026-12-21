<?php

use App\Http\Controllers\Billing\BillingPeriodController;
use Illuminate\Support\Facades\Route;

//::::::::::::::::::::::::::::::::::::::::::::::::::::::::::::::::::::::: BILLING PERIOD ROUTES

// 🔒 view-billing-periods
Route::get('/',                                            [BillingPeriodController::class, 'index'])->middleware('can:view-billing-periods');

// any signed-in user (select options)
Route::get('/options',                                     [BillingPeriodController::class, 'options']);

// 🔒 view-billing-periods
Route::get('/defaults',                                    [BillingPeriodController::class, 'defaults'])->middleware('can:view-billing-periods');

// 🔒 view-billing-periods
Route::get('/{billingPeriod}',                             [BillingPeriodController::class, 'show'])->middleware('can:view-billing-periods');

// 🔒 create-billing-periods
Route::post('/',                                            [BillingPeriodController::class, 'store'])->middleware('can:create-billing-periods');

// 🔒 edit-billing-periods
Route::put('/{billingPeriod}',                             [BillingPeriodController::class, 'update'])->middleware('can:edit-billing-periods');

// 🔒 close-billing-periods
Route::put('/{billingPeriod}/toggle-close',                [BillingPeriodController::class, 'toggleClose'])->middleware('can:close-billing-periods');

// 🔒 delete-billing-periods
Route::delete('/{billingPeriod}',                             [BillingPeriodController::class, 'destroy'])->middleware('can:delete-billing-periods');
