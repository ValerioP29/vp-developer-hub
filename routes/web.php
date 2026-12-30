<?php

use App\Http\Controllers\ClientController;
use App\Http\Controllers\HomeController;
use App\Http\Controllers\InvoiceController;
use App\Http\Controllers\WorkLogController;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Route;

Route::get('/', fn () => redirect(auth()->check() ? '/dashboard' : '/login'));
Route::get('/health', function () {
    try {
        DB::table('invoices')->limit(1)->get(['id', 'kind']);
        DB::table('goals')->limit(1)->get(['id']);

        return response()->json(['status' => 'ok']);
    } catch (Throwable) {
        return response()->json(['status' => 'unavailable'], 503);
    }
})->middleware('throttle:30,1');

Route::middleware(['auth', 'owner', 'throttle:hub'])->group(function () {
    Route::get('/dashboard', [HomeController::class, 'dashboard']);
    Route::get('/statistiche', [HomeController::class, 'stats']);
    Route::put('/obiettivo', [HomeController::class, 'goal']);
    Route::put('/tasse', [HomeController::class, 'settings']);

    Route::get('/clienti', [ClientController::class, 'index']);
    Route::get('/clienti/nuovo', [ClientController::class, 'create']);
    Route::post('/clienti', [ClientController::class, 'store']);
    Route::get('/clienti/{client}', [ClientController::class, 'show'])->whereNumber('client');
    Route::get('/clienti/{client}/modifica', [ClientController::class, 'edit'])->whereNumber('client');
    Route::put('/clienti/{client}', [ClientController::class, 'update'])->whereNumber('client');
    Route::get('/clienti/{client}/riepilogo/{format}', [ClientController::class, 'export'])->whereNumber('client')->whereIn('format', ['pdf', 'csv']);
    Route::post('/clienti/{client}/lavori', [WorkLogController::class, 'store'])->whereNumber('client');

    Route::get('/lavori/{log}', [WorkLogController::class, 'edit'])->whereNumber('log');
    Route::put('/lavori/{log}', [WorkLogController::class, 'update'])->whereNumber('log');
    Route::delete('/lavori/{log}', [WorkLogController::class, 'destroy'])->whereNumber('log');

    Route::get('/fatture/nuova', [InvoiceController::class, 'create']);
    Route::post('/fatture', [InvoiceController::class, 'store']);
    Route::get('/fatture/{invoice}', [InvoiceController::class, 'edit'])->whereNumber('invoice');
    Route::put('/fatture/{invoice}', [InvoiceController::class, 'update'])->whereNumber('invoice');
    Route::delete('/fatture/{invoice}', [InvoiceController::class, 'destroy'])->whereNumber('invoice');
    Route::post('/fatture/{invoice}/incasso', [InvoiceController::class, 'pay'])->whereNumber('invoice');
    Route::delete('/fatture/{invoice}/incasso', [InvoiceController::class, 'unpay'])->whereNumber('invoice');
});
