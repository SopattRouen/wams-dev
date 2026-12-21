<?php

use App\Http\Controllers\Master\PaymentChannelController;
use Illuminate\Support\Facades\Route;

//::::::::::::::::::::::::::::::::::::::::::::::::::::::::::::::::::::::: PAYMENT CHANNEL ROUTES

// 🔒 view-payment-channels
Route::get('/',                                            [PaymentChannelController::class, 'index'])->middleware('can:view-payment-channels');

// any signed-in user (select options)
Route::get('/options',                                     [PaymentChannelController::class, 'options']);

// 🔒 view-payment-channels
Route::get('/{paymentChannel}',                            [PaymentChannelController::class, 'show'])->middleware('can:view-payment-channels');

// 🔒 create-payment-channels
Route::post('/',                                            [PaymentChannelController::class, 'store'])->middleware('can:create-payment-channels');

// 🔒 edit-payment-channels
Route::post('/{paymentChannel}',                            [PaymentChannelController::class, 'update'])->middleware('can:edit-payment-channels');

// 🔒 toggle-payment-channels
Route::put('/{paymentChannel}/toggle-status',              [PaymentChannelController::class, 'toggleStatus'])->middleware('can:toggle-payment-channels');

// 🔒 delete-payment-channels
Route::delete('/{paymentChannel}',                            [PaymentChannelController::class, 'destroy'])->middleware('can:delete-payment-channels');
