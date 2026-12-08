<?php

namespace App\Http\Controllers;

use App\Models\AcessoLog;
use App\Models\Estudante;
use App\Support\Presenca;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Inertia\Inertia;

/**
 * "Painel do dia" (somente administrador): quem está na escola agora, quem já saiu,
 * quem chegou atrasado e quem ainda não passou pela portaria.
 */
class PainelController extends Controller
{
    public function index(Request $request)
    {
        $hoje = now()->format('Y-m-d');

        $validados = $request->validate([
            'data' => ['nullable', 'date_format:Y-m-d', 'before_or_equal:today'],
        ], [
            'data.date_format' => 'Informe uma data válida.',
            'data.before_or_equal' => 'Escolha hoje ou uma data passada.',
        ]);

        $dia = $validados['data'] ?? $hoje;
        $ehHoje = $dia === $hoje;

        $horaLimite = Presenca::horaLimite(
            (string) config('escola.hora_inicio'),
            (int) config('escola.tolerancia_minutos')
        );

        $estudantes = Estudante::query()
            ->where('ativo', true)
            ->orderBy('nome')
            ->get(['id', 'nome', 'matricula', 'serie', 'turma']);

        $porId = $estudantes->keyBy('id');
        $porMatricula = $estudantes->keyBy('matricula');

        // Passagens liberadas do dia, agrupadas por aluno.
        $passagens = [];
        AcessoLog::query()
            ->passagens()
            ->whereBetween('data_hora', ["{$dia} 00:00:00", "{$dia} 23:59:59"])
            ->orderBy('data_hora')
            ->orderBy('id')
            ->get(['id', 'aluno_id', 'matricula', 'data_hora', 'movimento'])
            ->each(function (AcessoLog $log) use (&$passagens, $porId, $porMatricula) {
                $estudante = ($log->aluno_id ? $porId->get($log->aluno_id) : null)
                    ?? ($log->matricula ? $porMatricula->get($log->matricula) : null);

                if ($estudante) {
                    $passagens[$estudante->id][] = [
                        'quando' => Carbon::parse($log->data_hora)->format('Y-m-d H:i:s'),
                        'movimento' => $log->movimento->value,
                    ];
                }
            });

        $listas = ['na_escola' => [], 'saiu' => [], 'atrasados' => [], 'sem_entrada' => []];
        $presentes = 0;

        foreach ($estudantes as $estudante) {
            $resumo = Presenca::resumirDia($passagens[$estudante->id] ?? [], $horaLimite);
            $status = Presenca::classificarDia($resumo, $ehHoje);

            $linha = [
                'id' => $estudante->id,
                'nome' => $estudante->nome,
                'turma' => $estudante->descricaoTurma(),
                'entrada' => $resumo['entrada'] ? substr($resumo['entrada'], 0, 5) : null,
                'saida' => $resumo['saida'] ? substr($resumo['saida'], 0, 5) : null,
                'permanencia_minutos' => $resumo['permanencia_minutos'],
            ];

            if ($status === Presenca::SEM_REGISTRO || $status === Presenca::AUSENTE) {
                $listas['sem_entrada'][] = $linha;

                continue;
            }

            $presentes++;
            $listas[$resumo['situacao'] === Presenca::NA_ESCOLA ? 'na_escola' : 'saiu'][] = $linha;

            if ($status === Presenca::ATRASADO) {
                $listas['atrasados'][] = $linha;
            }
        }

        $ativos = $estudantes->count();

        // Em datas passadas sem aula (fim de semana, feriado) ninguém "faltou".
        $semAula = ! $ehHoje
            && Presenca::diasLetivos([$dia => $presentes], $ativos, (float) config('escola.fracao_minima_dia_letivo')) === [];

        return Inertia::render('painel', [
            'data' => $dia,
            'ehHoje' => $ehHoje,
            'semAula' => $semAula,
            'horaLimite' => substr($horaLimite, 0, 5),
            'atualizadoEm' => now()->format('H:i'),
            'contagens' => [
                'ativos' => $ativos,
                'presentes' => $presentes,
                'na_escola' => count($listas['na_escola']),
                'saiu' => count($listas['saiu']),
                'atrasados' => count($listas['atrasados']),
                'sem_entrada' => count($listas['sem_entrada']),
            ],
            'listas' => $listas,
        ]);
    }
}
