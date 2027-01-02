<?php

use App\Http\Controllers\AnalisisController;
use App\Http\Controllers\ExpenseController;
use App\Http\Controllers\SalesController;
use Illuminate\Support\Facades\Route;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

Route::get('/login', fn(Request $r) => $r->wantsJson()
    ? response()->json(['ok' => true])
    : redirect('http://localhost:3000/login'))->name('login');

Route::post('/login', function (Request $r) {
    $data = $r->validate(['email' => 'required|email', 'password' => 'required']);
    if (!Auth::attempt($data)) {
        return response()->json(['message' => 'Email atau kata sandi salah.'], 422);
    }
    $r->session()->regenerate();
    return response()->json(['ok' => 'Berhasil masuk.']);
})->middleware('throttle:5,1');

Route::middleware('auth')->group(function () {
    Route::post('/logout', function (Request $r) {
        Auth::logout();
        $r->session()->invalidate();
        $r->session()->regenerateToken();
        return response()->json(['ok' => 'Sudah keluar.']);
    });

    Route::get('/', [AnalisisController::class, 'index'])->name('home');
    Route::post('/import', [AnalisisController::class, 'import'])->name('import');
    Route::post('/analisis', [AnalisisController::class, 'analyze'])->name('analyze');
    Route::post('/usulan/{id}', [AnalisisController::class, 'decide'])->whereNumber('id')->name('decide');
    Route::get('/usulan/unduh', [AnalisisController::class, 'export'])->name('export');
    Route::post('/usulan/{id}/diterapkan', [AnalisisController::class, 'applied'])->whereNumber('id')->name('applied');

    Route::get('/penjualan', [SalesController::class, 'index'])->name('sales');
    Route::post('/penjualan/{id?}', [SalesController::class, 'save'])->whereNumber('id')->name('sales.save');
    Route::delete('/penjualan/{id}', [SalesController::class, 'delete'])->whereNumber('id')->name('sales.delete');

    Route::get('/pengeluaran', [ExpenseController::class, 'index'])->name('expenses');
    Route::post('/pengeluaran', [ExpenseController::class, 'store'])->name('expenses.store');
    Route::delete('/pengeluaran/{id}', [ExpenseController::class, 'delete'])->whereNumber('id')->name('expenses.delete');
});
