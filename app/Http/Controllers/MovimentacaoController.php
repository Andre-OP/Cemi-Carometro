<?php

namespace App\Http\Controllers;

use App\Enums\MovimentoEnum;
use App\Enums\ResultadoEnum;
use App\Models\AcessoLog;
use App\Models\Estudante;
use App\Models\User;
use App\Support\Csv;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Inertia\Inertia;

/**
 * Relatório de entradas e saídas (tela inicial "Movimentações").
 *
 * - Administrador: vê todos os alunos.
 * - Aluno / responsável: vê somente os alunos que acompanha
 *   (ver User::estudantesAcompanhados e AcessoLog::scopeVisivelPara).
 */
class MovimentacaoController extends Controller
{
    private const POR_PAGINA = 20;

    // Teto de linhas por arquivo exportado (protege o servidor; use filtros para períodos maiores).
    private const LIMITE_EXPORTACAO = 50000;

    public function index(Request $request)
    {
        /** @var User $user */
        $user = $request->user();

        $filtros = $this->filtrosValidados($request);

        $movimentacoes = $this->consultaFiltrada($user, $filtros)
            ->with('estudante:id,nome,serie,turma')
            ->paginate(self::POR_PAGINA)
            ->withQueryString()
            ->through(fn (AcessoLog $log) => $this->formatarMovimentacao($log));

        return Inertia::render('movimentacoes', [
            'logs' => $movimentacoes,
            'filtros' => $filtros,
            'resumo' => $this->resumoDoDia($user),
        ]);
    }

    /**
     * Baixa em CSV (para o Excel) exatamente o que a tela mostra, com os mesmos filtros.
     * Cada perfil só exporta o que já pode ver.
     */
    public function exportar(Request $request)
    {
        /** @var User $user */
        $user = $request->user();

        $filtros = $this->filtrosValidados($request);
        $consulta = $this->consultaFiltrada($user, $filtros)->with('estudante:id,nome,serie,turma');

        $arquivo = 'movimentacoes-'.now()->format('Ymd-His').'.csv';

        return response()->streamDownload(function () use ($consulta) {
            $saida = fopen('php://output', 'w');
            fwrite($saida, "\xEF\xBB\xBF"); // BOM: o Excel reconhece os acentos (UTF-8)

            $escrever = fn (array $linha) => fputcsv($saida, Csv::linha($linha), ';', '"', '', "\r\n");

            $escrever(['Data', 'Hora', 'Aluno', 'Matrícula', 'Turma', 'Movimento', 'Resultado', 'Ponto de acesso']);

            $escritas = 0;
            foreach ($consulta->lazy(500) as $log) {
                $linha = $this->formatarMovimentacao($log);
                $escrever([
                    Carbon::parse($linha['data'])->format('d/m/Y'),
                    $linha['hora'],
                    $linha['nome'],
                    $linha['matricula'],
                    $linha['turma'],
                    // Acesso negado não é entrada nem saída.
                    $log->resultado === ResultadoEnum::LIBERADO ? $linha['movimento'] : '',
                    $linha['resultado'],
                    $linha['maquina'],
                ]);

                if (++$escritas >= self::LIMITE_EXPORTACAO) {
                    break;
                }
            }

            fclose($saida);
        }, $arquivo, ['Content-Type' => 'text/csv; charset=UTF-8']);
    }

    /**
     * @return array{busca: ?string, de: ?string, ate: ?string, movimento: ?string}
     */
    private function filtrosValidados(Request $request): array
    {
        $validados = $request->validate([
            'busca' => ['nullable', 'string', 'max:100'],
            'de' => ['nullable', 'date_format:Y-m-d'],
            'ate' => ['nullable', 'date_format:Y-m-d'],
            'movimento' => ['nullable', Rule::in([MovimentoEnum::ENTRADA->value, MovimentoEnum::SAIDA->value])],
        ], [
            'busca.max' => 'A busca deve ter no máximo 100 caracteres.',
            'de.date_format' => 'Informe a data inicial em um formato válido.',
            'ate.date_format' => 'Informe a data final em um formato válido.',
            'movimento.in' => 'Escolha Entrada ou Saída.',
        ]);

        $busca = isset($validados['busca']) ? trim($validados['busca']) : null;
        $de = $validados['de'] ?? null;
        $ate = $validados['ate'] ?? null;

        // Datas invertidas: troca em vez de devolver uma lista vazia.
        if ($de && $ate && $de > $ate) {
            [$de, $ate] = [$ate, $de];
        }

        return [
            'busca' => $busca,
            'de' => $de,
            'ate' => $ate,
            'movimento' => $validados['movimento'] ?? null,
        ];
    }

    /** Consulta ordenada (mais recentes primeiro) com a visibilidade do perfil e os filtros. */
    private function consultaFiltrada(User $user, array $filtros)
    {
        $consulta = AcessoLog::query()->visivelPara($user);

        if (filled($filtros['busca'])) {
            $busca = $filtros['busca'];
            $consulta->where(function ($q) use ($busca) {
                $q->where('usuario', 'like', "%{$busca}%")
                    ->orWhere('matricula', 'like', "%{$busca}%");
            });
        }

        if ($filtros['de']) {
            $consulta->where('data_hora', '>=', "{$filtros['de']} 00:00:00");
        }

        if ($filtros['ate']) {
            $consulta->where('data_hora', '<=', "{$filtros['ate']} 23:59:59");
        }

        if ($filtros['movimento']) {
            $consulta->where('movimento', $filtros['movimento']);
        }

        return $consulta->orderByDesc('data_hora')->orderByDesc('id');
    }

    private function formatarMovimentacao(AcessoLog $log): array
    {
        // data_hora é gravada em horário de Brasília (ver incontrol:sync).
        $quando = Carbon::parse($log->data_hora);
        $estudante = $log->estudante;

        return [
            'id' => $log->id,
            'data' => $quando->format('Y-m-d'),
            'hora' => $quando->format('H:i:s'),
            'nome' => $estudante?->nome ?: ($log->usuario ?: 'Desconhecido'),
            'matricula' => $log->matricula,
            'turma' => $estudante?->descricaoTurma(),
            'movimento' => $log->movimento?->value,
            'resultado' => $log->resultado?->value,
            'maquina' => $log->maquina,
        ];
    }

    /**
     * Resumo de hoje: para o administrador, totais gerais; para aluno/responsável,
     * um cartão por aluno acompanhado (primeira entrada, última saída e situação).
     * Só conta acessos liberados nas entradas/saídas.
     * (Público apenas para ser testado diretamente; não está ligado a nenhuma rota.)
     */
    public function resumoDoDia(User $user): array
    {
        $hoje = now()->format('Y-m-d');

        $doDia = AcessoLog::query()
            ->visivelPara($user)
            ->whereBetween('data_hora', ["{$hoje} 00:00:00", "{$hoje} 23:59:59"]);

        if ($user->is_admin) {
            $liberados = (clone $doDia)->where('resultado', ResultadoEnum::LIBERADO->value);

            return [
                'tipo' => 'geral',
                'data' => $hoje,
                'total' => (clone $doDia)->count(),
                'entradas' => (clone $liberados)->where('movimento', MovimentoEnum::ENTRADA->value)->count(),
                'saidas' => (clone $liberados)->where('movimento', MovimentoEnum::SAIDA->value)->count(),
                'negados' => (clone $doDia)->where('resultado', ResultadoEnum::NEGADO->value)->count(),
            ];
        }

        $logsLiberados = (clone $doDia)
            ->where('resultado', ResultadoEnum::LIBERADO->value)
            ->orderBy('data_hora')
            ->orderBy('id')
            ->get();

        $alunos = $user->estudantesAcompanhados()
            ->map(function (Estudante $estudante) use ($logsLiberados) {
                $doAluno = $logsLiberados
                    ->filter(fn (AcessoLog $log) => (int) $log->aluno_id === (int) $estudante->id
                        || (string) $log->matricula === (string) $estudante->matricula)
                    ->values();

                $entrada = $doAluno->first(fn (AcessoLog $log) => $log->movimento === MovimentoEnum::ENTRADA);
                $saida = $doAluno->last(fn (AcessoLog $log) => $log->movimento === MovimentoEnum::SAIDA);
                $ultimo = $doAluno->last();

                return [
                    'id' => $estudante->id,
                    'nome' => $estudante->nome,
                    'turma' => $estudante->descricaoTurma(),
                    'entrada' => $entrada ? Carbon::parse($entrada->data_hora)->format('H:i') : null,
                    'saida' => $saida ? Carbon::parse($saida->data_hora)->format('H:i') : null,
                    'situacao' => ! $ultimo
                        ? 'sem_registro'
                        : ($ultimo->movimento === MovimentoEnum::ENTRADA ? 'na_escola' : 'saiu'),
                ];
            })
            ->values()
            ->all();

        return [
            'tipo' => 'alunos',
            'data' => $hoje,
            'alunos' => $alunos,
        ];
    }
}
