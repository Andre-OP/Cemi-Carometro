<?php

namespace App\Support;

use App\Enums\MovimentoEnum;

/**
 * Regras de presença calculadas a partir das passagens pela portaria.
 *
 * É uma classe pura (sem banco de dados nem framework), para que as regras possam
 * ser testadas isoladamente. Uma "passagem" é um array:
 *
 *   ['quando' => 'Y-m-d H:i:s', 'movimento' => 'Entrada' | 'Saída']
 *
 * Passagens com outro movimento (por exemplo, acessos negados) são ignoradas.
 */
final class Presenca
{
    // Situação do aluno no momento (a partir da última passagem do dia).
    public const NA_ESCOLA = 'na_escola';
    public const SAIU = 'saiu';
    public const SEM_REGISTRO = 'sem_registro';

    // Classificação de um dia letivo.
    public const PRESENTE = 'presente';
    public const ATRASADO = 'atrasado';
    public const AUSENTE = 'ausente';

    private const HORA_INICIO_PADRAO = '07:30';

    /**
     * Horário (HH:MM:SS) a partir do qual a entrada é considerada atraso.
     * Ex.: horaLimite('07:30', 10) === '07:40:00'. Valores inválidos usam 07:30.
     */
    public static function horaLimite(string $horaInicio, int $toleranciaMinutos = 0): string
    {
        if (! preg_match('/^(\d{1,2}):(\d{2})(?::\d{2})?$/', trim($horaInicio), $m)
            || (int) $m[1] > 23 || (int) $m[2] > 59) {
            return self::horaLimite(self::HORA_INICIO_PADRAO, $toleranciaMinutos);
        }

        $total = (int) $m[1] * 60 + (int) $m[2] + max(0, $toleranciaMinutos);
        $total = min($total, 23 * 60 + 59);

        return sprintf('%02d:%02d:00', intdiv($total, 60), $total % 60);
    }

    /**
     * Resume as passagens de UM dia de UM aluno.
     *
     * @param  array<int, array{quando: string, movimento: string}>  $passagens
     * @return array{entrada: ?string, saida: ?string, situacao: string, permanencia_minutos: ?int, atrasado: bool, passagens: int}
     */
    public static function resumirDia(array $passagens, string $horaLimite): array
    {
        $validas = self::validas($passagens);

        $entrada = null;
        $saida = null;
        foreach ($validas as $passagem) {
            if ($passagem['movimento'] === MovimentoEnum::ENTRADA->value && $entrada === null) {
                $entrada = $passagem['quando'];
            }
            if ($passagem['movimento'] === MovimentoEnum::SAIDA->value) {
                $saida = $passagem['quando'];
            }
        }

        $ultima = $validas === [] ? null : $validas[count($validas) - 1];
        $situacao = match (true) {
            $ultima === null => self::SEM_REGISTRO,
            $ultima['movimento'] === MovimentoEnum::ENTRADA->value => self::NA_ESCOLA,
            default => self::SAIU,
        };

        // Permanência só faz sentido quando o aluno já saiu.
        $permanencia = null;
        if ($situacao === self::SAIU && $entrada !== null && $saida !== null) {
            $permanencia = max(0, intdiv(strtotime($saida) - strtotime($entrada), 60));
        }

        return [
            'entrada' => $entrada === null ? null : self::hora($entrada),
            'saida' => $saida === null ? null : self::hora($saida),
            'situacao' => $situacao,
            'permanencia_minutos' => $permanencia,
            'atrasado' => $entrada !== null && self::hora($entrada) > $horaLimite,
            'passagens' => count($validas),
        ];
    }

    /**
     * Classifica um dia letivo já resumido. "Hoje" sem entrada ainda não é falta:
     * o aluno pode estar a caminho.
     *
     * @param  array{entrada: ?string, atrasado: bool}  $resumo
     */
    public static function classificarDia(array $resumo, bool $ehHoje = false): string
    {
        if ($resumo['entrada'] === null) {
            return $ehHoje ? self::SEM_REGISTRO : self::AUSENTE;
        }

        return $resumo['atrasado'] ? self::ATRASADO : self::PRESENTE;
    }

    /**
     * Quais dias foram letivos, a partir de quantos alunos distintos entraram em cada dia.
     * Um dia é letivo quando pelo menos $fracaoMinima dos alunos ativos (mínimo 1) entrou.
     *
     * @param  array<string, int>  $alunosPorDia  ['Y-m-d' => quantidade de alunos que entraram]
     * @return array<int, string>  dias em ordem crescente
     */
    public static function diasLetivos(array $alunosPorDia, int $alunosAtivos, float $fracaoMinima = 0.10): array
    {
        $minimo = max(1, (int) ceil($alunosAtivos * max(0.0, $fracaoMinima)));

        $dias = [];
        foreach ($alunosPorDia as $dia => $quantidade) {
            if ((int) $quantidade >= $minimo) {
                $dias[] = (string) $dia;
            }
        }
        sort($dias);

        return $dias;
    }

    /**
     * Frequência de um aluno em um período.
     *
     * @param  array<string, array<int, array{quando: string, movimento: string}>>  $passagensPorDia  ['Y-m-d' => passagens]
     * @param  array<int, string>  $diasLetivos
     * @return array{dias: array<int, array<string, mixed>>, totais: array<string, mixed>}
     */
    public static function resumirPeriodo(array $passagensPorDia, array $diasLetivos, string $horaLimite, ?string $hoje = null): array
    {
        // Dias letivos + qualquer dia em que o aluno passou pela portaria (ex.: sábado letivo).
        $diasComPassagem = [];
        foreach ($passagensPorDia as $dia => $passagens) {
            if (self::validas($passagens) !== []) {
                $diasComPassagem[] = (string) $dia;
            }
        }
        $dias = array_values(array_unique(array_merge($diasLetivos, $diasComPassagem)));
        sort($dias);

        $linhas = [];
        $totais = ['dias_letivos' => 0, 'presencas' => 0, 'atrasos' => 0, 'faltas' => 0];
        $minutosDeChegada = [];

        foreach ($dias as $dia) {
            $resumo = self::resumirDia($passagensPorDia[$dia] ?? [], $horaLimite);
            $status = self::classificarDia($resumo, $dia === $hoje);
            $linhas[] = ['dia' => $dia] + $resumo + ['status' => $status];

            if ($status === self::SEM_REGISTRO) {
                continue; // hoje, ainda sem entrada: não entra na contagem
            }

            $totais['dias_letivos']++;
            if ($status === self::AUSENTE) {
                $totais['faltas']++;

                continue;
            }

            $totais['presencas']++;
            if ($status === self::ATRASADO) {
                $totais['atrasos']++;
            }
            [$h, $m] = array_map('intval', explode(':', $resumo['entrada']));
            $minutosDeChegada[] = $h * 60 + $m;
        }

        $totais['percentual_presenca'] = $totais['dias_letivos'] > 0
            ? (int) round($totais['presencas'] / $totais['dias_letivos'] * 100)
            : null;
        $totais['media_chegada'] = null;
        if ($minutosDeChegada !== []) {
            $media = (int) round(array_sum($minutosDeChegada) / count($minutosDeChegada));
            $totais['media_chegada'] = sprintf('%02d:%02d', intdiv($media, 60), $media % 60);
        }

        return ['dias' => $linhas, 'totais' => $totais];
    }

    /** "2026-11-24 07:10:05" -> "07:10:05" */
    public static function hora(string $quando): string
    {
        return substr($quando, 11, 8);
    }

    /**
     * Mantém só Entrada/Saída com data, em ordem cronológica (desempate pela ordem original).
     *
     * @return array<int, array{quando: string, movimento: string, ordem: int}>
     */
    private static function validas(array $passagens): array
    {
        $validas = [];
        foreach (array_values($passagens) as $ordem => $passagem) {
            $movimento = $passagem['movimento'] ?? null;
            $quando = $passagem['quando'] ?? null;

            $ehPassagem = $movimento === MovimentoEnum::ENTRADA->value || $movimento === MovimentoEnum::SAIDA->value;
            if ($ehPassagem && is_string($quando) && strlen($quando) >= 19) {
                $validas[] = ['quando' => $quando, 'movimento' => $movimento, 'ordem' => $ordem];
            }
        }

        usort($validas, fn (array $a, array $b) => [$a['quando'], $a['ordem']] <=> [$b['quando'], $b['ordem']]);

        return $validas;
    }
}
