<?php

use App\Http\Controllers\Master\BranchController;
use Illuminate\Support\Facades\Route;

//::::::::::::::::::::::::::::::::::::::::::::::::::::::::::::::::::::::: BRANCH ROUTES

// 🔒 view-branches
Route::get('/',                                            [BranchController::class, 'index'])->middleware('can:view-branches');

// any signed-in user (select options, branch switcher)
Route::get('/options',                                     [BranchController::class, 'options']);

// 🔒 view-branches
Route::get('/{branch}',                                    [BranchController::class, 'show'])->middleware('can:view-branches');

// 🔒 create-branches
Route::post('/',                                            [BranchController::class, 'store'])->middleware('can:create-branches');

// 🔒 edit-branches
// POST (multipart) as well, so the logo can be uploaded with the form.
Route::post('/{branch}',                                   [BranchController::class, 'update'])->middleware('can:edit-branches');
Route::put('/{branch}',                                    [BranchController::class, 'update'])->middleware('can:edit-branches');
Route::patch('/{branch}/toggle-status',                    [BranchController::class, 'toggleStatus'])->middleware('can:edit-branches');

// 🔒 delete-branches
Route::delete('/{branch}',                                 [BranchController::class, 'destroy'])->middleware('can:delete-branches');
