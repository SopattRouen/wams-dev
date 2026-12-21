<?php

use Illuminate\Foundation\Inspiring;
use App\Models\Billing\Invoice;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');


// Issued invoices past their due date and still unpaid become overdue.
Artisan::command('invoices:mark-overdue', function () {
    $this->info(Invoice::markOverdue() . ' invoice(s) marked overdue.');
})->purpose('Mark unpaid invoices past their due date as overdue');

Schedule::command('invoices:mark-overdue')->dailyAt('00:05');
