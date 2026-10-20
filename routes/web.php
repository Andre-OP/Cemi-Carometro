<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\AlunoController;
use App\Http\Controllers\AuthController;

Route::middleware('auth')->group(function () {
    Route::get('/', [AlunoController::class, 'index']);
    Route::get('/senha', [AuthController::class, 'editPassword'])->name('password.edit');
    Route::put('/senha', [AuthController::class, 'updatePassword'])->name('password.update');
    Route::post('/logout', [AuthController::class, 'destroy'])->name('logout');

    Route::middleware('admin')->group(function () {
        Route::get('/estudantes/cadastro', [AlunoController::class, 'create']);
        Route::post('/estudantes/cadastro', [AlunoController::class, 'store']);
        Route::post('/estudantes/cadastro/csv', [AlunoController::class, 'importCsv']);
    });
});

Route::get('/login', [AuthController::class, 'create'])->name('login');
Route::post('/login', [AuthController::class, 'store']);

Route::get('/register', [AuthController::class, 'createRegister'])->name('register');
Route::post('/register', [AuthController::class, 'storeRegister']);