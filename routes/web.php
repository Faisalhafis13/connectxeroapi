<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\XeroController;

Route::get('/', fn () => view('welcome'));

Route::get('login-xero', [XeroController::class, 'redirectToXero']);
Route::get('callback', [XeroController::class, 'callback']);

// Route::get('/invoices', [XeroController::class, 'getInvoices']);
// Route::post('/invoices', [XeroController::class, 'createInvoice']);
// Route::put('/invoices/{id}', [XeroController::class, 'updateInvoice']);
// Route::delete('/invoices/{id}', [XeroController::class, 'deleteInvoice']);
