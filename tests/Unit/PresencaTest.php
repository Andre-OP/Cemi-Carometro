<?php

namespace Tests\Unit;

use App\Support\Presenca;
use PHPUnit\Framework\TestCase;

class PresencaTest extends TestCase
{
    private const LIMITE = '07:40:00';

    private function p(string $quando, string $movimento): array
    {
        return ['quando' => $quando, 'movimento' => $movimento];
    }

    // ---- horaLimite ---------------------------------------------------------

    public function test_hora_limite_soma_a_tolerancia(): void
    {
        $this->assertSame('07:40:00', Presenca::horaLimite('07:30', 10));
        $this->assertSame('08:05:00', Presenca::horaLimite('07:30:00', 35));
        $this->assertSame('07:30:00', Presenca::horaLimite('7:30', 0));
    }

    public function test_hora_limite_invalida_usa_o_padrao_e_nao_passa_de_meia_noite(): void
    {
        $this->assertSame('07:40:00', Presenca::horaLimite('lixo', 10));
        $this->assertSame('07:40:00', Presenca::horaLimite('25:99', 10));
        $this->assertSame('23:59:00', Presenca::horaLimite('23:50', 120));
    }

    // ---- resumirDia -----------------------------------------------------------

    public function test_dia_sem_passagens(): void
    {
        $r = Presenca::resumirDia([], self::LIMITE);

        $this->assertNull($r['entrada']);
        $this->assertNull($r['saida']);
        $this->assertSame(Presenca::SEM_REGISTRO, $r['situacao']);
        $this->assertNull($r['permanencia_minutos']);
        $this->assertFalse($r['atrasado']);
        $this->assertSame(0, $r['passagens']);
    }

    public function test_aluno_que_entrou_esta_na_escola(): void
    {
        $r = Presenca::resumirDia([$this->p('2026-11-24 07:10:00', 'Entrada')], self::LIMITE);

        $this->assertSame('07:10:00', $r['entrada']);
        $this->assertNull($r['saida']);
        $this->assertSame(Presenca::NA_ESCOLA, $r['situacao']);
        $this->assertNull($r['permanencia_minutos']);
        $this->assertFalse($r['atrasado']);
    }

    public function test_aluno_que_saiu_tem_permanencia(): void
    {
        $r = Presenca::resumirDia([
            $this->p('2026-11-24 12:30:00', 'Saída'),
            $this->p('2026-11-24 07:10:00', 'Entrada'), // fora de ordem de propósito
        ], self::LIMITE);

        $this->assertSame('07:10:00', $r['entrada']);
        $this->assertSame('12:30:00', $r['saida']);
        $this->assertSame(Presenca::SAIU, $r['situacao']);
        $this->assertSame(320, $r['permanencia_minutos']); // 5h20
    }

    public function test_saiu_e_voltou_esta_na_escola_com_primeira_entrada_e_ultima_saida(): void
    {
        $r = Presenca::resumirDia([
            $this->p('2026-11-24 07:10:00', 'Entrada'),
            $this->p('2026-11-24 10:00:00', 'Saída'),
            $this->p('2026-11-24 11:00:00', 'Entrada'),
        ], self::LIMITE);

        $this->assertSame('07:10:00', $r['entrada']);
        $this->assertSame('10:00:00', $r['saida']);
        $this->assertSame(Presenca::NA_ESCOLA, $r['situacao']);
        $this->assertNull($r['permanencia_minutos']);
    }

    public function test_atraso_considera_a_tolerancia(): void
    {
        $noLimite = Presenca::resumirDia([$this->p('2026-11-24 07:40:00', 'Entrada')], self::LIMITE);
        $depois = Presenca::resumirDia([$this->p('2026-11-24 07:40:01', 'Entrada')], self::LIMITE);

        $this->assertFalse($noLimite['atrasado']);
        $this->assertTrue($depois['atrasado']);
    }

    public function test_movimentos_que_nao_sao_passagem_sao_ignorados(): void
    {
        $r = Presenca::resumirDia([
            $this->p('2026-11-24 07:05:00', 'Desconhecido'),
            ['quando' => '', 'movimento' => 'Entrada'],
            ['movimento' => 'Entrada'],
        ], self::LIMITE);

        $this->assertSame(Presenca::SEM_REGISTRO, $r['situacao']);
        $this->assertSame(0, $r['passagens']);
    }

    // ---- classificarDia -------------------------------------------------------

    public function test_classificacao_do_dia(): void
    {
        $presente = ['entrada' => '07:10:00', 'atrasado' => false];
        $atrasado = ['entrada' => '08:00:00', 'atrasado' => true];
        $ausente = ['entrada' => null, 'atrasado' => false];

        $this->assertSame(Presenca::PRESENTE, Presenca::classificarDia($presente));
        $this->assertSame(Presenca::ATRASADO, Presenca::classificarDia($atrasado));
        $this->assertSame(Presenca::AUSENTE, Presenca::classificarDia($ausente));
        // Hoje, sem entrada ainda: pode estar a caminho.
        $this->assertSame(Presenca::SEM_REGISTRO, Presenca::classificarDia($ausente, true));
    }

    // ---- diasLetivos ----------------------------------------------------------

    public function test_dia_letivo_exige_fracao_minima_dos_alunos(): void
    {
        $porDia = [
            '2026-11-23' => 450,
            '2026-11-24' => 3,   // feriado: só funcionários
            '2026-11-22' => 0,
            '2026-11-25' => 100, // exatamente 10% de 1000
        ];

        $this->assertSame(['2026-11-23', '2026-11-25'], Presenca::diasLetivos($porDia, 1000, 0.10));
    }

    public function test_dia_letivo_com_poucos_alunos_exige_pelo_menos_um(): void
    {
        $this->assertSame(['2026-11-24'], Presenca::diasLetivos(['2026-11-24' => 1, '2026-11-25' => 0], 6, 0.10));
        $this->assertSame([], Presenca::diasLetivos([], 0));
    }

    // ---- resumirPeriodo -------------------------------------------------------

    public function test_frequencia_do_periodo(): void
    {
        $passagens = [
            '2026-11-23' => [$this->p('2026-11-23 07:10:00', 'Entrada'), $this->p('2026-11-23 12:30:00', 'Saída')],
            '2026-11-24' => [$this->p('2026-11-24 07:50:00', 'Entrada'), $this->p('2026-11-24 12:30:00', 'Saída')],
            // 25 e 26: sem registro => faltas
            '2026-11-27' => [$this->p('2026-11-27 07:20:00', 'Entrada')], // hoje: ainda na escola
        ];
        $letivos = ['2026-11-23', '2026-11-24', '2026-11-25', '2026-11-26', '2026-11-27'];

        $r = Presenca::resumirPeriodo($passagens, $letivos, self::LIMITE, '2026-11-27');

        $this->assertCount(5, $r['dias']);
        $this->assertSame(
            ['presente', 'atrasado', 'ausente', 'ausente', 'presente'],
            array_column($r['dias'], 'status')
        );
        $this->assertSame(5, $r['totais']['dias_letivos']);
        $this->assertSame(3, $r['totais']['presencas']);
        $this->assertSame(1, $r['totais']['atrasos']);
        $this->assertSame(2, $r['totais']['faltas']);
        $this->assertSame(60, $r['totais']['percentual_presenca']);
        // (07:10 + 07:50 + 07:20) / 3 = 07:26,67 -> 07:27
        $this->assertSame('07:27', $r['totais']['media_chegada']);
    }

    public function test_hoje_sem_entrada_nao_conta_como_falta(): void
    {
        $r = Presenca::resumirPeriodo([], ['2026-11-26', '2026-11-27'], self::LIMITE, '2026-11-27');

        $this->assertSame(['ausente', 'sem_registro'], array_column($r['dias'], 'status'));
        $this->assertSame(1, $r['totais']['dias_letivos']);
        $this->assertSame(1, $r['totais']['faltas']);
        $this->assertSame(0, $r['totais']['percentual_presenca']);
        $this->assertNull($r['totais']['media_chegada']);
    }

    public function test_dia_nao_letivo_com_passagem_aparece_como_presenca(): void
    {
        $passagens = ['2026-11-28' => [$this->p('2026-11-28 08:00:00', 'Entrada')]]; // sábado

        $r = Presenca::resumirPeriodo($passagens, ['2026-11-27'], self::LIMITE, null);

        $this->assertSame(['2026-11-27', '2026-11-28'], array_column($r['dias'], 'dia'));
        $this->assertSame(['ausente', 'atrasado'], array_column($r['dias'], 'status'));
    }

    public function test_periodo_sem_dias_nao_tem_percentual(): void
    {
        $r = Presenca::resumirPeriodo([], [], self::LIMITE);

        $this->assertSame([], $r['dias']);
        $this->assertNull($r['totais']['percentual_presenca']);
    }
}
