<?php

use App\Http\Controllers\Api\AcessoLogController;
use Illuminate\Support\Facades\Route;

Route::middleware(['web', 'auth'])->get('/acessos', [AcessoLogController::class, 'index']);
