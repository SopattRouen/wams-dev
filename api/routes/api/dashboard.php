<?php

use App\Http\Controllers\Billing\DashboardController;
use Illuminate\Support\Facades\Route;

//::::::::::::::::::::::::::::::::::::::::::::::::::::::::::::::::::::::: DASHBOARD ROUTES

// 🔒 view-billing-dashboard
Route::get('/billing',                                      [DashboardController::class, 'billing'])->middleware('can:view-billing-dashboard');
