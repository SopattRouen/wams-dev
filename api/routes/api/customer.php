<?php

use App\Http\Controllers\Customer\CustomerController;
use Illuminate\Support\Facades\Route;

//::::::::::::::::::::::::::::::::::::::::::::::::::::::::::::::::::::::: CUSTOMER ROUTES

// 🔒 view-customers
Route::get('/',                                            [CustomerController::class, 'index'])->middleware('can:view-customers');

// any signed-in user (select options)
Route::get('/options',                                     [CustomerController::class, 'options']);

// 🔒 view-customers
Route::get('/export/excel',                                [CustomerController::class, 'exportExcel'])->middleware('can:view-customers');

// 🔒 view-customers
Route::get('/{customer}',                                  [CustomerController::class, 'show'])->middleware('can:view-customers');

// 🔒 create-customers
Route::post('/',                                            [CustomerController::class, 'store'])->middleware('can:create-customers');

// 🔒 edit-customers
Route::put('/{customer}',                                  [CustomerController::class, 'update'])->middleware('can:edit-customers');

// 🔒 delete-customers
Route::delete('/{customer}',                                  [CustomerController::class, 'destroy'])->middleware('can:delete-customers');
