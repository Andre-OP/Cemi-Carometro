<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use App\Models\AcessoLog;

class AcessoLogController extends Controller
{
    /**
     * Últimas movimentações (50 por página). Administrador vê todas; aluno/responsável
     * vê somente as dos alunos que acompanha. Exige login (rota com middleware "auth").
     */
    public function index(Request $request)
    {
        return AcessoLog::visivelPara($request->user())
            ->latest('data_hora')
            ->paginate(50);
    }
}
