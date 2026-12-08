<?php

namespace App\Http\Controllers;

use App\Enums\MovimentoEnum;
use App\Models\AcessoLog;
use App\Models\Estudante;
use App\Models\User;
use App\Support\Csv;
use App\Support\Presenca;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Inertia\Inertia;

/**
 * Frequência mensal de um aluno: dias presentes, atrasos e faltas, com o horário de
 * entrada e saída de cada dia.
 *
 * - Administrador: escolhe qualquer aluno.
 * - Responsável / aluno: só os alunos que acompanha.
 *
 * Os "dias letivos" são deduzidos das próprias passagens: um dia conta quando uma fração
 * mínima dos alunos ativos entrou (ver config/escola.php). Assim não é preciso cadastrar
 * calendário nem feriados.
 */
class FrequenciaController extends Controller
{
    public function index(Request $request)
    {
        /** @var User $user */
        $user = $request->user();

        $alunos = $this->alunosDisponiveis($user);
        $aluno = $this->alunoSelecionado($request, $user, $alunos);
        $mes = $this->mesSelecionado($request);

        $inicio = Carbon::createFromFormat('Y-m-d', "{$mes}-01")->startOfDay();
        $mesAtual = now()->format('Y-m');

        $frequencia = $aluno ? $this->calcular($aluno, $mes) : null;

        return Inertia::render('frequencia', [
            'alunos' => $alunos->map(fn (Estudante $e) => [
                'id' => $e->id,
                'nome' => $e->nome,
                'turma' => $e->descricaoTurma(),
            ])->values()->all(),
            'aluno' => $aluno ? [
                'id' => $aluno->id,
                'nome' => $aluno->nome,
                'turma' => $aluno->descricaoTurma(),
                'matricula' => $aluno->matricula,
            ] : null,
            'mes' => $mes,
            'mesAnterior' => $inicio->copy()->subMonth()->format('Y-m'),
            'proximoMes' => $mes < $mesAtual ? $inicio->copy()->addMonth()->format('Y-m') : null,
            'horaLimite' => substr($this->horaLimite(), 0, 5),
            'dias' => $frequencia['dias'] ?? [],
            'totais' => $frequencia['totais'] ?? null,
        ]);
    }

    /** Baixa a frequência do mês em CSV (Excel). */
    public function exportar(Request $request)
    {
        /** @var User $user */
        $user = $request->user();

        $alunos = $this->alunosDisponiveis($user);
        $aluno = $this->alunoSelecionado($request, $user, $alunos);
        abort_if(! $aluno, 404);

        $mes = $this->mesSelecionado($request);
        $frequencia = $this->calcular($aluno, $mes);

        $situacoes = [
            Presenca::PRESENTE => 'Presente',
            Presenca::ATRASADO => 'Atrasado',
            Presenca::AUSENTE => 'Falta',
            Presenca::SEM_REGISTRO => 'Sem registro',
        ];

        $arquivo = "frequencia-{$aluno->matricula}-{$mes}.csv";

        return response()->streamDownload(function () use ($aluno, $frequencia, $situacoes) {
            $saida = fopen('php://output', 'w');
            fwrite($saida, "\xEF\xBB\xBF");

            $escrever = fn (array $linha) => fputcsv($saida, Csv::linha($linha), ';', '"', '', "\r\n");

            $escrever(['Aluno', 'Matrícula', 'Data', 'Situação', 'Entrada', 'Saída', 'Permanência (min)']);
            foreach ($frequencia['dias'] as $dia) {
                $escrever([
                    $aluno->nome,
                    $aluno->matricula,
                    Carbon::parse($dia['dia'])->format('d/m/Y'),
                    $situacoes[$dia['status']] ?? $dia['status'],
                    $dia['entrada'] ? substr($dia['entrada'], 0, 5) : '',
                    $dia['saida'] ? substr($dia['saida'], 0, 5) : '',
                    $dia['permanencia_minutos'] ?? '',
                ]);
            }

            fclose($saida);
        }, $arquivo, ['Content-Type' => 'text/csv; charset=UTF-8']);
    }

    /** @return \Illuminate\Support\Collection<int, Estudante> */
    private function alunosDisponiveis(User $user)
    {
        return $user->is_admin
            ? Estudante::where('ativo', true)->orderBy('nome')->get(['id', 'nome', 'matricula', 'serie', 'turma'])
            : $user->estudantesAcompanhados()->sortBy('nome')->values();
    }

    private function alunoSelecionado(Request $request, User $user, $alunos): ?Estudante
    {
        $id = $request->validate([
            'estudante' => ['nullable', 'integer'],
        ])['estudante'] ?? null;

        if ($id === null) {
            // Responsável com um único aluno (o caso comum) já abre direto nele.
            return $user->is_admin ? null : $alunos->first();
        }

        // Administrador pode abrir qualquer aluno (inclusive inativo); os demais, só os seus.
        if ($user->is_admin) {
            return Estudante::findOrFail($id);
        }

        $aluno = $alunos->firstWhere('id', (int) $id);
        abort_if(! $aluno, 403);

        return $aluno;
    }

    private function mesSelecionado(Request $request): string
    {
        $mes = $request->validate([
            'mes' => ['nullable', 'date_format:Y-m'],
        ], [
            'mes.date_format' => 'Informe o mês no formato AAAA-MM.',
        ])['mes'] ?? null;

        return $mes ?? now()->format('Y-m');
    }

    private function horaLimite(): string
    {
        return Presenca::horaLimite(
            (string) config('escola.hora_inicio'),
            (int) config('escola.tolerancia_minutos')
        );
    }

    /**
     * @return array{dias: array<int, array<string, mixed>>, totais: array<string, mixed>}
     */
    private function calcular(Estudante $aluno, string $mes): array
    {
        $inicio = Carbon::createFromFormat('Y-m-d', "{$mes}-01")->startOfDay();
        $de = $inicio->format('Y-m-d').' 00:00:00';
        $ate = $inicio->copy()->endOfMonth()->format('Y-m-d').' 23:59:59';

        // Quantos alunos ativos entraram em cada dia do mês (para deduzir os dias letivos).
        $alunosPorDia = AcessoLog::query()
            ->passagens()
            ->where('movimento', MovimentoEnum::ENTRADA->value)
            ->whereBetween('data_hora', [$de, $ate])
            ->whereIn('matricula', fn ($q) => $q->select('matricula')->from('estudantes')->where('ativo', true))
            ->selectRaw('DATE(data_hora) as dia, COUNT(DISTINCT matricula) as alunos')
            ->groupByRaw('DATE(data_hora)')
            ->pluck('alunos', 'dia')
            ->mapWithKeys(fn ($quantidade, $dia) => [(string) $dia => (int) $quantidade])
            ->all();

        $diasLetivos = Presenca::diasLetivos(
            $alunosPorDia,
            Estudante::where('ativo', true)->count(),
            (float) config('escola.fracao_minima_dia_letivo')
        );

        $passagensPorDia = [];
        AcessoLog::query()
            ->passagens()
            ->doEstudante($aluno)
            ->whereBetween('data_hora', [$de, $ate])
            ->orderBy('data_hora')
            ->orderBy('id')
            ->get(['data_hora', 'movimento'])
            ->each(function (AcessoLog $log) use (&$passagensPorDia) {
                $quando = Carbon::parse($log->data_hora)->format('Y-m-d H:i:s');
                $passagensPorDia[substr($quando, 0, 10)][] = [
                    'quando' => $quando,
                    'movimento' => $log->movimento->value,
                ];
            });

        return Presenca::resumirPeriodo(
            $passagensPorDia,
            $diasLetivos,
            $this->horaLimite(),
            now()->format('Y-m-d')
        );
    }
}
