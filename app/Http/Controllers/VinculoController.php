<?php

namespace App\Http\Controllers;

use App\Models\Estudante;
use App\Models\User;
use Illuminate\Http\Request;
use Inertia\Inertia;

/**
 * "Meus alunos": o responsável vê quais alunos acompanha, adiciona outro filho com o
 * código de vínculo entregue pela secretaria e escolhe se quer receber avisos por e-mail.
 */
class VinculoController extends Controller
{
    public function index(Request $request)
    {
        /** @var User $user */
        $user = $request->user();

        // A conta do administrador não acompanha alunos.
        if ($user->is_admin) {
            return redirect()->route('estudantes.index');
        }

        $vinculados = $user->estudantes()->pluck('estudantes.id')->all();

        $alunos = $user->estudantesAcompanhados()
            ->map(fn (Estudante $estudante) => [
                'id' => $estudante->id,
                'nome' => $estudante->nome,
                'matricula' => $estudante->matricula,
                'turma' => $estudante->descricaoTurma(),
                'ativo' => (bool) $estudante->ativo,
                // Só o vínculo feito pelo código pode ser desfeito aqui; o do próprio aluno
                // (conta criada pela secretaria) e o de contas antigas não.
                'removivel' => in_array($estudante->id, $vinculados, true),
            ])
            ->values()
            ->all();

        return Inertia::render('vinculos', [
            'alunos' => $alunos,
            'notificarEmail' => (bool) $user->notificar_email,
            'avisosAtivos' => (bool) config('escola.notificar_email'),
            'email' => $user->email,
        ]);
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'matricula_aluno' => ['required', 'string', 'max:20'],
            'codigo' => ['required', 'string', 'max:20'],
        ], [
            'matricula_aluno.required' => 'Informe a matrícula do aluno.',
            'codigo.required' => 'Informe o código de vínculo entregue pela secretaria.',
        ]);

        $estudante = Estudante::codigoValido($data['matricula_aluno'], $data['codigo']);

        if (! $estudante) {
            return back()->withErrors([
                'codigo' => 'Matrícula ou código inválidos. Confira os dados com a secretaria da escola.',
            ]);
        }

        /** @var User $user */
        $user = $request->user();

        if ($user->estudantesAcompanhados()->contains('id', $estudante->id)) {
            return back()->with('status', "Você já acompanha {$estudante->nome}.");
        }

        $user->estudantes()->syncWithoutDetaching([$estudante->id]);

        return back()->with('status', "Pronto! Agora você acompanha {$estudante->nome}.");
    }

    public function destroy(Request $request, Estudante $estudante)
    {
        /** @var User $user */
        $user = $request->user();

        $removido = $user->estudantes()->detach($estudante->id);

        if (! $removido) {
            return back()->withErrors([
                'vinculo' => 'Este acesso não pode ser removido por aqui. Fale com a secretaria.',
            ]);
        }

        return back()->with('status', "{$estudante->nome} não aparece mais na sua lista.");
    }

    public function preferencias(Request $request)
    {
        $data = $request->validate([
            'notificar_email' => ['required', 'boolean'],
        ]);

        $request->user()->update(['notificar_email' => $data['notificar_email']]);

        return back()->with('status', $data['notificar_email']
            ? 'Você vai receber um e-mail a cada entrada e saída.'
            : 'Os avisos por e-mail foram desligados.');
    }
}
