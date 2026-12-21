<?php

use App\Http\Controllers\Master\AddressController;
use Illuminate\Support\Facades\Route;

//::::::::::::::::::::::::::::::::::::::::::::::::::::::::::::::::::::::: ADDRESS ROUTES

// any signed-in user (address selects): /address/provinces, /address/districts?province_id=…
Route::get('/{level}', [AddressController::class, 'index'])->whereIn('level', ['provinces', 'districts', 'communes', 'villages']);
