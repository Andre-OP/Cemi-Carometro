<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\AlunoController;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\EstudanteController;
use App\Http\Controllers\FrequenciaController;
use App\Http\Controllers\MovimentacaoController;
use App\Http\Controllers\PainelController;
use App\Http\Controllers\VinculoController;

Route::middleware('auth')->group(function () {
    // Tela inicial: relatório de entradas e saídas (cada perfil vê o que lhe cabe).
    Route::get('/', [MovimentacaoController::class, 'index'])->name('movimentacoes');
    Route::get('/movimentacoes/exportar', [MovimentacaoController::class, 'exportar'])->name('movimentacoes.exportar');

    // Frequência mensal (administrador: qualquer aluno; responsável: os seus).
    Route::get('/frequencia', [FrequenciaController::class, 'index'])->name('frequencia');
    Route::get('/frequencia/exportar', [FrequenciaController::class, 'exportar'])->name('frequencia.exportar');

    // "Meus alunos": o responsável vincula outro filho com o código da secretaria.
    Route::get('/vinculos', [VinculoController::class, 'index'])->name('vinculos');
    Route::post('/vinculos', [VinculoController::class, 'store'])->middleware('throttle:10,1');
    Route::put('/vinculos/preferencias', [VinculoController::class, 'preferencias'])->name('vinculos.preferencias');
    Route::delete('/vinculos/{estudante}', [VinculoController::class, 'destroy'])->whereNumber('estudante');

    Route::get('/senha', [AuthController::class, 'editPassword'])->name('password.edit');
    Route::put('/senha', [AuthController::class, 'updatePassword'])->name('password.update');
    Route::post('/logout', [AuthController::class, 'destroy'])->name('logout');

    Route::middleware('admin')->group(function () {
        Route::get('/painel', [PainelController::class, 'index'])->name('painel');

        Route::get('/estudantes', [EstudanteController::class, 'index'])->name('estudantes.index');
        Route::get('/estudantes/cadastro', [AlunoController::class, 'create']);
        Route::post('/estudantes/cadastro', [AlunoController::class, 'store']);
        Route::post('/estudantes/cadastro/csv', [AlunoController::class, 'importCsv']);

        Route::get('/estudantes/{estudante}', [EstudanteController::class, 'show'])->whereNumber('estudante')->name('estudantes.show');
        Route::put('/estudantes/{estudante}', [EstudanteController::class, 'update'])->whereNumber('estudante');
        Route::post('/estudantes/{estudante}/codigo', [EstudanteController::class, 'regenerarCodigo'])->whereNumber('estudante');
        Route::post('/estudantes/{estudante}/responsaveis', [EstudanteController::class, 'vincular'])->whereNumber('estudante');
        Route::delete('/estudantes/{estudante}/responsaveis/{responsavel}', [EstudanteController::class, 'desvincular'])
            ->whereNumber(['estudante', 'responsavel']);

        // Leitor de QR Code (antes era a tela inicial).
        Route::get('/verificador', [AlunoController::class, 'index'])->name('verificador');
    });
});

Route::get('/login', [AuthController::class, 'create'])->name('login');
// Limite de tentativas por minuto contra adivinhação de senha.
Route::post('/login', [AuthController::class, 'store'])->middleware('throttle:10,1');

Route::get('/register', [AuthController::class, 'createRegister'])->name('register');
// Limite de tentativas por minuto contra adivinhação do código de vínculo.
Route::post('/register', [AuthController::class, 'storeRegister'])->middleware('throttle:10,1');
