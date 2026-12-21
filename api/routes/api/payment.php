<?php

use App\Http\Controllers\Billing\PaymentController;
use Illuminate\Support\Facades\Route;

//::::::::::::::::::::::::::::::::::::::::::::::::::::::::::::::::::::::: PAYMENT ROUTES

// 🔒 view-payments
Route::get('/',                                            [PaymentController::class, 'index'])->middleware('can:view-payments');

// 🔒 view-payments
Route::get('/{payment}',                                   [PaymentController::class, 'show'])->middleware('can:view-payments');

// 🔒 create-payments
Route::post('/',                                            [PaymentController::class, 'store'])->middleware('can:create-payments');

// 🔒 reverse-payments
Route::put('/{payment}/reverse',                           [PaymentController::class, 'reverse'])->middleware('can:reverse-payments');
