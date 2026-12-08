<?php

namespace Tests\Unit;

use App\Support\CodigoVinculo;
use App\Support\Csv;
use PHPUnit\Framework\TestCase;

class CodigoVinculoTest extends TestCase
{
    public function test_codigo_tem_8_caracteres_do_alfabeto_sem_ambiguos(): void
    {
        for ($i = 0; $i < 200; $i++) {
            $codigo = CodigoVinculo::gerar();

            $this->assertSame(8, strlen($codigo));
            $this->assertSame(1, preg_match('/^[A-HJ-NP-Z2-9]{8}$/', $codigo), $codigo);
        }
    }

    public function test_gerar_usa_o_gerador_aleatorio_informado(): void
    {
        $this->assertSame('AAAAAAAA', CodigoVinculo::gerar(fn (int $max) => 0));
        $this->assertSame('99999999', CodigoVinculo::gerar(fn (int $max) => $max));
    }

    public function test_gerar_unico_evita_codigos_existentes(): void
    {
        $chamadas = 0;
        $codigo = CodigoVinculo::gerarUnico(function (string $c) use (&$chamadas) {
            return ++$chamadas < 3; // os dois primeiros "já existem"
        });

        $this->assertSame(3, $chamadas);
        $this->assertSame(8, strlen($codigo));
    }

    public function test_gerar_unico_desiste_depois_de_muitas_tentativas(): void
    {
        $this->expectException(\RuntimeException::class);

        CodigoVinculo::gerarUnico(fn (string $c) => true, 5);
    }

    public function test_normalizar_aceita_minusculas_hifen_e_espacos(): void
    {
        $this->assertSame('K7QM4XNB', CodigoVinculo::normalizar('k7qm-4xnb'));
        $this->assertSame('K7QM4XNB', CodigoVinculo::normalizar(' K7QM 4XNB '));
        $this->assertSame('', CodigoVinculo::normalizar(null));
    }

    public function test_formatar_para_exibicao(): void
    {
        $this->assertSame('K7QM-4XNB', CodigoVinculo::formatar('K7QM4XNB'));
        $this->assertSame('ABC', CodigoVinculo::formatar('ABC'));
        $this->assertSame('', CodigoVinculo::formatar(null));
    }

    // ---- Csv ------------------------------------------------------------------

    public function test_csv_neutraliza_formulas(): void
    {
        $this->assertSame("'=SOMA(A1)", Csv::celula('=SOMA(A1)'));
        $this->assertSame("'+55 61 99999", Csv::celula('+55 61 99999'));
        $this->assertSame("'-1", Csv::celula('-1'));
        $this->assertSame("'@usuario", Csv::celula('@usuario'));
    }

    public function test_csv_mantem_texto_comum_e_converte_nulo(): void
    {
        $this->assertSame('Ana Souza', Csv::celula('Ana Souza'));
        $this->assertSame('07:10:00', Csv::celula('07:10:00'));
        $this->assertSame('', Csv::celula(null));
        $this->assertSame('12', Csv::celula(12));
        $this->assertSame(['a', '', "'=x"], Csv::linha(['a', null, '=x']));
    }
}
