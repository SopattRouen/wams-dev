<?php

use App\Http\Controllers\Master\LookupController;
use Illuminate\Support\Facades\Route;

//::::::::::::::::::::::::::::::::::::::::::::::::::::::::::::::::::::::: LOOKUP ROUTES (customer types, meter sizes)

// any signed-in user (select options, every group)
Route::get('/options',                                     [LookupController::class, 'options']);

// One set of routes per group, each with its own permissions.
foreach (['customer_type' => 'customer-types', 'meter_size' => 'meter-sizes', 'reading_type' => 'reading-types', 'request_type' => 'request-types'] as $group => $perm) {
    Route::prefix($group)->group(function () use ($group, $perm) {
        Route::get('/',                         [LookupController::class, 'index'])->defaults('group', $group)->middleware("can:view-{$perm}");
        Route::get('/{lookup}',                 [LookupController::class, 'show'])->defaults('group', $group)->middleware("can:view-{$perm}");
        Route::post('/',                        [LookupController::class, 'store'])->defaults('group', $group)->middleware("can:create-{$perm}");
        Route::put('/{lookup}',                 [LookupController::class, 'update'])->defaults('group', $group)->middleware("can:edit-{$perm}");
        Route::put('/{lookup}/toggle-status',   [LookupController::class, 'toggleStatus'])->defaults('group', $group)->middleware("can:toggle-{$perm}");
        Route::delete('/{lookup}',              [LookupController::class, 'destroy'])->defaults('group', $group)->middleware("can:delete-{$perm}");
    });
}
