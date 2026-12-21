<?php

use App\Http\Controllers\Master\EmployeeController;
use Illuminate\Support\Facades\Route;

//::::::::::::::::::::::::::::::::::::::::::::::::::::::::::::::::::::::: EMPLOYEE ROUTES

// 🔒 view-employees
Route::get('/',                                            [EmployeeController::class, 'index'])->middleware('can:view-employees');

// any signed-in user (select options)
Route::get('/options',                                     [EmployeeController::class, 'options']);

// 🔒 view-employees
Route::get('/{employee}',                                  [EmployeeController::class, 'show'])->middleware('can:view-employees');

// 🔒 create-employees
Route::post('/',                                            [EmployeeController::class, 'store'])->middleware('can:create-employees');

// 🔒 edit-employees
Route::put('/{employee}',                                  [EmployeeController::class, 'update'])->middleware('can:edit-employees');

// 🔒 toggle-employees
Route::put('/{employee}/toggle-status',                    [EmployeeController::class, 'toggleStatus'])->middleware('can:toggle-employees');

// 🔒 delete-employees
Route::delete('/{employee}',                                  [EmployeeController::class, 'destroy'])->middleware('can:delete-employees');
