<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\CriaDadosDaEscola;
use Tests\TestCase;

class ExportacaoCsvTest extends TestCase
{
    use CriaDadosDaEscola;
    use RefreshDatabase;

    /** @return array<int, array<int, string>> */
    private function linhasCsv(string $conteudo): array
    {
        $conteudo = preg_replace('/^\xEF\xBB\xBF/', '', $conteudo);

        return array_map(
            fn (string $linha) => str_getcsv($linha, ';', '"', ''),
            array_values(array_filter(explode("\r\n", $conteudo), fn ($linha) => $linha !== ''))
        );
    }

    public function test_visitante_nao_exporta(): void
    {
        $this->get('/movimentacoes/exportar')->assertRedirect('/login');
    }

    public function test_exportacao_traz_cabecalho_bom_e_as_passagens(): void
    {
        $ana = $this->criarEstudante('Ana Souza', '1001');
        $this->entrada($ana, '2026-11-24 07:10:00');
        $this->saida($ana, '2026-11-24 12:30:00');

        $resposta = $this->actingAs($this->criarAdmin())->get('/movimentacoes/exportar');

        $resposta->assertOk()->assertHeader('content-type', 'text/csv; charset=UTF-8');
        $this->assertStringContainsString('attachment', $resposta->headers->get('content-disposition'));
        $conteudo = $resposta->streamedContent();
        $this->assertStringStartsWith("\xEF\xBB\xBF", $conteudo);

        $linhas = $this->linhasCsv($conteudo);
        $this->assertSame(
            ['Data', 'Hora', 'Aluno', 'Matrícula', 'Turma', 'Movimento', 'Resultado', 'Ponto de acesso'],
            $linhas[0]
        );
        $this->assertCount(3, $linhas);
        // Mais recente primeiro.
        $this->assertSame(['24/11/2026', '12:30:00', 'Ana Souza', '1001', '1ª série · Turma A', 'Saída', 'Acesso Liberado', 'Portaria'], $linhas[1]);
        $this->assertSame('Entrada', $linhas[2][5]);
    }

    public function test_responsavel_exporta_somente_os_alunos_dele(): void
    {
        $ana = $this->criarEstudante('Ana Souza', '1001');
        $beto = $this->criarEstudante('Beto Lima', '1002');
        $mae = $this->criarResponsavel('mae@exemplo.com', $ana);
        $this->entrada($ana, '2026-11-24 07:10:00');
        $this->entrada($beto, '2026-11-24 07:20:00');

        $conteudo = $this->actingAs($mae)->get('/movimentacoes/exportar')->streamedContent();

        $this->assertStringContainsString('Ana Souza', $conteudo);
        $this->assertStringNotContainsString('Beto Lima', $conteudo);
    }

    public function test_exportacao_respeita_os_filtros_da_tela(): void
    {
        $ana = $this->criarEstudante('Ana Souza', '1001');
        $this->entrada($ana, '2026-11-24 07:10:00');
        $this->saida($ana, '2026-11-24 12:30:00');
        $this->entrada($ana, '2026-11-20 07:05:00');

        $linhas = $this->linhasCsv(
            $this->actingAs($this->criarAdmin())
                ->get('/movimentacoes/exportar?'.http_build_query(['de' => '2026-11-24', 'ate' => '2026-11-24', 'movimento' => 'Saída']))
                ->streamedContent()
        );

        $this->assertCount(2, $linhas);
        $this->assertSame('Saída', $linhas[1][5]);
    }

    public function test_filtro_invalido_na_exportacao_volta_com_erro(): void
    {
        $this->actingAs($this->criarAdmin())
            ->get('/movimentacoes/exportar?de=isso-nao-e-data')
            ->assertSessionHasErrors('de');
    }

    public function test_celulas_que_parecem_formula_sao_neutralizadas(): void
    {
        $perigoso = $this->criarEstudante('=HYPERLINK("http://mal.example")', '1001');
        $this->entrada($perigoso, '2026-11-24 07:10:00');

        $linhas = $this->linhasCsv(
            $this->actingAs($this->criarAdmin())->get('/movimentacoes/exportar')->streamedContent()
        );

        $this->assertStringStartsWith("'=", $linhas[1][2]);
    }
}
