<?php

use App\Http\Controllers\CustomerOrderReceiptController;
use Illuminate\Support\Facades\Route;

Route::redirect('/', '/admin/login');

Route::middleware(['web', 'auth'])->group(function (): void {
    Route::get('/admin/customer-orders/{customerOrder}/receipt', [CustomerOrderReceiptController::class, 'full'])
        ->name('customer-orders.receipt');
    Route::get('/admin/customer-orders/{customerOrder}/receipt/dp', [CustomerOrderReceiptController::class, 'downPayment'])
        ->name('customer-orders.receipt.dp');
});
