<?php

use App\Http\Controllers\Auth\AuthController;
use App\Http\Controllers\Setting\ConfigController;
use App\Http\Controllers\Setting\SettingController;
use Illuminate\Support\Facades\Route;

// :::::::::::::::::::::::::::::::::::::::::::::::::::::: RATE LIMIT 120 TIMES PER MINUTE
Route::middleware('throttle:1000000,1')->group(function () {

    Route::get('/', function () {
        return 'API is running';
    });

    // :::::::::::::::::::::::::::::::::::::::::::::::: PHARMACY

    Route::prefix('v1')->middleware(['throttle:1000000,1', 'log.api'])->group(function () {

        Route::post('auth/login', [AuthController::class, 'login'])->middleware('throttle:500,1');
        Route::post('auth/refresh-token', [AuthController::class, 'refreshToken'])->middleware('throttle:500,1');
        Route::post('auth/register', [AuthController::class, 'register'])->middleware('throttle:500,1');
        Route::post('auth/register/check-email', [AuthController::class, 'checkEmail'])->middleware('throttle:60,1');
        Route::post('auth/register/send-otp', [AuthController::class, 'sendRegisterOtp'])->middleware('throttle:otp-send');
        Route::post('auth/forgot-password/send-otp', [AuthController::class, 'sendForgotPasswordOtp'])->middleware('throttle:otp-send');
        Route::post('auth/forgot-password/reset', [AuthController::class, 'resetPasswordWithOtp'])->middleware('throttle:20,1');

        Route::get('setting/get-translate', [SettingController::class, 'getTranslate'])->middleware('throttle:500,1');
        Route::get('config/public', [ConfigController::class, 'publicSetting'])->middleware('throttle:500,1');

        Route::middleware(['authentication.jwt.auth'])->group(function () {
            Route::prefix('auth')->group(function () {
                require __DIR__.'/api/auth.php';
            });
            Route::prefix('user')->group(function () {
                require __DIR__.'/api/user.php';
            });
            Route::prefix('setting')->group(function () {
                require __DIR__.'/api/setting.php';
            });
            Route::prefix('config')->group(function () {
                require __DIR__.'/api/config.php';
            });

            // :::::::::::::::::::::::::::::::::::::::: WATER AUTHORITY
            Route::prefix('report')->group(function () {
                require __DIR__.'/api/report.php';
            });
            Route::prefix('dashboard')->group(function () {
                require __DIR__.'/api/dashboard.php';
            });
            Route::prefix('company-setting')->group(function () {
                require __DIR__.'/api/company-setting.php';
            });
            Route::prefix('branch')->group(function () {
                require __DIR__.'/api/branch.php';
            });

            Route::prefix('zone')->group(function () {
                require __DIR__.'/api/zone.php';
            });
            Route::prefix('employee')->group(function () {
                require __DIR__.'/api/employee.php';
            });
            Route::prefix('tariff')->group(function () {
                require __DIR__.'/api/tariff.php';
            });
            Route::prefix('payment-channel')->group(function () {
                require __DIR__.'/api/payment-channel.php';
            });
            Route::prefix('lookup')->group(function () {
                require __DIR__.'/api/lookup.php';
            });
            Route::prefix('address')->group(function () {
                require __DIR__.'/api/address.php';
            });
            Route::prefix('customer')->group(function () {
                require __DIR__.'/api/customer.php';
            });
            Route::prefix('connection')->group(function () {
                require __DIR__.'/api/connection.php';
            });
            Route::prefix('meter')->group(function () {
                require __DIR__.'/api/meter.php';
            });
            Route::prefix('billing-period')->group(function () {
                require __DIR__.'/api/billing-period.php';
            });
            Route::prefix('meter-reading')->group(function () {
                require __DIR__.'/api/meter-reading.php';
            });
            Route::prefix('invoice')->group(function () {
                require __DIR__.'/api/invoice.php';
            });
            Route::prefix('payment')->group(function () {
                require __DIR__.'/api/payment.php';
            });
            Route::prefix('service-request')->group(function () {
                require __DIR__.'/api/service-request.php';
            });
        });
    });

    // :::::::::::::::::::::::::::::::::::::::::::::::: PHARMACY

});
