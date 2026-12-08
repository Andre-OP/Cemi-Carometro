<?php

namespace App\Http\Controllers;

use App\Models\AcessoLog;
use App\Models\Estudante;
use App\Models\User;
use App\Support\CodigoVinculo;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Inertia\Inertia;

/**
 * Estudantes (somente administrador; rotas protegidas pelo middleware "admin"):
 * lista, ficha do aluno, edição, código de vínculo e responsáveis.
 */
class EstudanteController extends Controller
{
    public function index(Request $request)
    {
        $busca = trim((string) $request->query('busca', ''));

        $estudantes = Estudante::query()
            ->withMax('acessoLogs', 'data_hora')
            ->when($busca !== '', function ($query) use ($busca) {
                $query->where(function ($q) use ($busca) {
                    $q->where('nome', 'like', "%{$busca}%")
                        ->orWhere('matricula', 'like', "%{$busca}%");
                });
            })
            ->orderBy('nome')
            ->paginate(20)
            ->withQueryString()
            ->through(fn (Estudante $estudante) => [
                'id' => $estudante->id,
                'nome' => $estudante->nome,
                'matricula' => $estudante->matricula,
                'serie' => $estudante->serie,
                'turma' => $estudante->turma,
                'ativo' => (bool) $estudante->ativo,
                'ultima_movimentacao' => $estudante->acesso_logs_max_data_hora
                    ? Carbon::parse($estudante->acesso_logs_max_data_hora)->format('Y-m-d H:i:s')
                    : null,
            ]);

        return Inertia::render('estudantes', [
            'estudantes' => $estudantes,
            'busca' => $busca,
        ]);
    }

    public function show(Estudante $estudante)
    {
        $responsaveis = $estudante->responsaveis()
            ->orderBy('name')
            ->get(['users.id', 'users.name', 'users.email'])
            ->map(fn (User $responsavel) => [
                'id' => $responsavel->id,
                'nome' => $responsavel->name,
                'email' => $responsavel->email,
            ])
            ->all();

        $ultimas = AcessoLog::query()
            ->doEstudante($estudante)
            ->orderByDesc('data_hora')
            ->orderByDesc('id')
            ->limit(15)
            ->get()
            ->map(function (AcessoLog $log) {
                $quando = Carbon::parse($log->data_hora);

                return [
                    'id' => $log->id,
                    'data' => $quando->format('Y-m-d'),
                    'hora' => $quando->format('H:i:s'),
                    'movimento' => $log->movimento?->value,
                    'resultado' => $log->resultado?->value,
                    'maquina' => $log->maquina,
                ];
            })
            ->all();

        return Inertia::render('estudante', [
            'estudante' => [
                'id' => $estudante->id,
                'nome' => $estudante->nome,
                'matricula' => $estudante->matricula,
                'serie' => $estudante->serie,
                'turma' => $estudante->turma,
                'ativo' => (bool) $estudante->ativo,
                'codigo' => CodigoVinculo::formatar($estudante->codigo_vinculo),
            ],
            'responsaveis' => $responsaveis,
            'ultimas' => $ultimas,
        ]);
    }

    public function update(Request $request, Estudante $estudante)
    {
        $request->merge([
            'nome' => Str::squish((string) $request->input('nome')),
            'turma' => $request->filled('turma') ? Str::upper(trim((string) $request->input('turma'))) : null,
            'serie' => $request->filled('serie') ? trim((string) $request->input('serie')) : null,
        ]);

        $data = $request->validate([
            'nome' => ['required', 'string', 'max:255', "regex:/^[\\pL\\pM][\\pL\\pM\\s.'-]*$/u"],
            'serie' => ['nullable', 'in:1,2,3'],
            'turma' => ['nullable', 'regex:/^[A-Z]$/'],
            'ativo' => ['required', 'boolean'],
        ], [
            'nome.required' => 'Informe o nome do aluno.',
            'nome.regex' => 'O nome deve conter apenas letras.',
            'serie.in' => 'A série deve ser 1, 2 ou 3.',
            'turma.regex' => 'A turma deve ser uma letra (A a Z).',
        ]);

        $estudante->update($data);

        // A conta do próprio aluno (criada pela secretaria) acompanha o nome.
        User::where('estudante_id', $estudante->id)->update(['name' => $estudante->nome]);

        return back()->with('status', 'Dados do aluno atualizados.');
    }

    public function regenerarCodigo(Estudante $estudante)
    {
        $estudante->renovarCodigoVinculo();

        return back()->with('status', 'Novo código gerado. O código anterior deixou de valer.');
    }

    public function vincular(Request $request, Estudante $estudante)
    {
        $data = $request->validate([
            'email' => ['required', 'email', 'max:255'],
        ], [
            'email.required' => 'Informe o e-mail do responsável.',
            'email.email' => 'Informe um e-mail válido.',
        ]);

        $responsavel = User::where('email', Str::lower(trim($data['email'])))
            ->where('is_admin', false)
            ->first();

        if (! $responsavel) {
            return back()->withErrors([
                'email' => 'Nenhuma conta de responsável com este e-mail. A família pode criar a conta em /register com o código de vínculo.',
            ]);
        }

        $estudante->responsaveis()->syncWithoutDetaching([$responsavel->id]);

        return back()->with('status', "{$responsavel->name} agora acompanha {$estudante->nome}.");
    }

    public function desvincular(Estudante $estudante, User $responsavel)
    {
        $estudante->responsaveis()->detach($responsavel->id);

        return back()->with('status', "{$responsavel->name} não acompanha mais {$estudante->nome}.");
    }
}
