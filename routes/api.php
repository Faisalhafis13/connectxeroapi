<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\XeroController;

Route::get('/invoices', [XeroController::class, 'getInvoices'])->name('list-invoice');
Route::post('/invoices', [XeroController::class, 'createInvoice']);
Route::put('/invoices/{id}', [XeroController::class, 'updateInvoice']);
Route::delete('/invoices/{id}', [XeroController::class, 'deleteInvoice']);
Route::post('/invoices/bulk', [XeroController::class,'sendBulkInvoices']);
Route::post('/api/invoices/void-all', [XeroController::class, 'voidAllInvoices']);
Route::post('/invoices/void-all', [XeroController::class, 'voidAllInvoices']);
Route::post('/invoices/void-all', [XeroController::class, 'voidAllInvoices']);
Route::get('/api/xero-items', [XeroController::class, 'getItems']);
