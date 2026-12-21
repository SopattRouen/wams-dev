<?php

use App\Http\Controllers\Service\ServiceRequestController;
use Illuminate\Support\Facades\Route;

//::::::::::::::::::::::::::::::::::::::::::::::::::::::::::::::::::::::: SERVICE REQUEST ROUTES

// 🔒 view-service-requests
Route::get('/',                                            [ServiceRequestController::class, 'index'])->middleware('can:view-service-requests');

// 🔒 view-service-requests
Route::get('/{serviceRequest}',                            [ServiceRequestController::class, 'show'])->middleware('can:view-service-requests');

// 🔒 create-service-requests
Route::post('/',                                            [ServiceRequestController::class, 'store'])->middleware('can:create-service-requests');

// 🔒 edit-service-requests
Route::put('/{serviceRequest}',                            [ServiceRequestController::class, 'update'])->middleware('can:edit-service-requests');

// 🔒 update-status-service-requests
Route::put('/{serviceRequest}/status',                     [ServiceRequestController::class, 'updateStatus'])->middleware('can:update-status-service-requests');

// 🔒 delete-service-requests
Route::delete('/{serviceRequest}',                            [ServiceRequestController::class, 'destroy'])->middleware('can:delete-service-requests');
