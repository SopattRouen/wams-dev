<?php

use App\Http\Controllers\Billing\InvoiceController;
use Illuminate\Support\Facades\Route;

//::::::::::::::::::::::::::::::::::::::::::::::::::::::::::::::::::::::: INVOICE ROUTES

// 🔒 view-invoices
Route::get('/',                                            [InvoiceController::class, 'index'])->middleware('can:view-invoices');

// 🔒 create-payments (the payment form)
Route::get('/outstanding',                                 [InvoiceController::class, 'outstanding'])->middleware('can:create-payments');

// 🔒 view-invoices (print every invoice of a period / zone)
Route::get('/print-batch',                                 [InvoiceController::class, 'printBatch'])->middleware('can:view-invoices');

// 🔒 view-meter-readings — meter readers save a closed period's invoices
// (mobile app) to print them on paper
Route::get('/print-closed',                                [InvoiceController::class, 'printClosed'])->middleware('can:view-meter-readings');

// 🔒 generate-invoices
Route::post('/generate',                                    [InvoiceController::class, 'generate'])->middleware('can:generate-invoices');
Route::post('/issue',                                       [InvoiceController::class, 'issue'])->middleware('can:generate-invoices');

// 🔒 generate-invoices — issued invoices back to draft (one, some, or a whole period / zone)
Route::post('/unissue',                                     [InvoiceController::class, 'unissue'])->middleware('can:generate-invoices');

// 🔒 view-invoices
Route::get('/{invoice}',                                   [InvoiceController::class, 'show'])->middleware('can:view-invoices');

// 🔒 delete-invoices
Route::delete('/{invoice}',                                   [InvoiceController::class, 'destroy'])->middleware('can:delete-invoices');
