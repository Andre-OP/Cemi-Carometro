<?php
use App\Http\Controllers\Api\AcessoLogController;
Route::middleware('web')->get('/acessos', [AcessoLogController::class, 'index']);
