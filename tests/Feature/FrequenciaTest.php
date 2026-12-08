<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\Concerns\CriaDadosDaEscola;
use Tests\TestCase;

class FrequenciaTest extends TestCase
{
    use CriaDadosDaEscola;
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        config([
            'escola.hora_inicio' => '07:30',
            'escola.tolerancia_minutos' => 10,
            'escola.fracao_minima_dia_letivo' => 0.10,
        ]);
    }

    /** Ana: presente (05/10), atrasada (06/10), faltou (07/10). Beto entrou nos três dias. */
    private function montarOutubro(): array
    {
        $ana = $this->criarEstudante('Ana Souza', '1001');
        $beto = $this->criarEstudante('Beto Lima', '1002');

        $this->entrada($ana, '2026-10-05 07:20:00');
        $this->saida($ana, '2026-10-05 12:30:00');
        $this->entrada($ana, '2026-10-06 07:50:00');
        $this->saida($ana, '2026-10-06 12:35:00');

        $this->entrada($beto, '2026-10-05 07:25:00');
        $this->entrada($beto, '2026-10-06 07:20:00');
        $this->entrada($beto, '2026-10-07 07:20:00');

        return [$ana, $beto];
    }

    /** @return array<int, array<int, string>> */
    private function linhasCsv(string $conteudo): array
    {
        $conteudo = preg_replace('/^\xEF\xBB\xBF/', '', $conteudo);

        return array_map(
            fn (string $linha) => str_getcsv($linha, ';', '"', ''),
            array_values(array_filter(explode("\r\n", $conteudo), fn ($linha) => $linha !== ''))
        );
    }

    public function test_responsavel_ve_a_frequencia_do_proprio_aluno_sem_escolher(): void
    {
        [$ana] = $this->montarOutubro();
        $mae = $this->criarResponsavel('mae@exemplo.com', $ana);

        $this->actingAs($mae)
            ->get('/frequencia?mes=2026-10')
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->where('aluno.nome', 'Ana Souza')
                ->where('mes', '2026-10')
                ->where('mesAnterior', '2026-09')
                ->where('proximoMes', '2026-11')
                ->where('horaLimite', '07:40')
                ->where('totais.dias_letivos', 3)
                ->where('totais.presencas', 2)
                ->where('totais.atrasos', 1)
                ->where('totais.faltas', 1)
                ->where('totais.percentual_presenca', 67)
                ->where('totais.media_chegada', '07:35')
                ->has('dias', 3)
                ->where('dias.0.dia', '2026-10-05')
                ->where('dias.0.status', 'presente')
                ->where('dias.0.permanencia_minutos', 310)
                ->where('dias.1.status', 'atrasado')
                ->where('dias.2.status', 'ausente'));
    }

    public function test_responsavel_nao_abre_a_frequencia_de_outro_aluno(): void
    {
        [$ana, $beto] = $this->montarOutubro();
        $mae = $this->criarResponsavel('mae@exemplo.com', $ana);

        $this->actingAs($mae)->get("/frequencia?estudante={$beto->id}&mes=2026-10")->assertForbidden();
        $this->actingAs($mae)->get("/frequencia/exportar?estudante={$beto->id}&mes=2026-10")->assertForbidden();
    }

    public function test_administrador_escolhe_o_aluno(): void
    {
        [$ana, $beto] = $this->montarOutubro();
        $admin = $this->criarAdmin();

        $this->actingAs($admin)
            ->get('/frequencia?mes=2026-10')
            ->assertInertia(fn (Assert $page) => $page->where('aluno', null)->has('alunos', 2));

        $this->actingAs($admin)
            ->get("/frequencia?estudante={$beto->id}&mes=2026-10")
            ->assertInertia(fn (Assert $page) => $page
                ->where('aluno.nome', 'Beto Lima')
                ->where('totais.faltas', 0)
                ->where('totais.presencas', 3));
    }

    public function test_aluno_inexistente_da_404_para_administrador(): void
    {
        $this->actingAs($this->criarAdmin())->get('/frequencia?estudante=99999')->assertNotFound();
    }

    public function test_mes_invalido_e_recusado(): void
    {
        [$ana] = $this->montarOutubro();
        $mae = $this->criarResponsavel('mae@exemplo.com', $ana);

        $this->actingAs($mae)->get('/frequencia?mes=outubro')->assertSessionHasErrors('mes');
    }

    public function test_mes_sem_movimento_nao_tem_dias_letivos_nem_faltas(): void
    {
        [$ana] = $this->montarOutubro();
        $mae = $this->criarResponsavel('mae@exemplo.com', $ana);

        $this->actingAs($mae)
            ->get('/frequencia?mes=2026-08')
            ->assertInertia(fn (Assert $page) => $page
                ->has('dias', 0)
                ->where('totais.dias_letivos', 0)
                ->where('totais.percentual_presenca', null));
    }

    public function test_mes_atual_nao_tem_proximo_mes(): void
    {
        [$ana] = $this->montarOutubro();
        $mae = $this->criarResponsavel('mae@exemplo.com', $ana);

        $this->actingAs($mae)
            ->get('/frequencia')
            ->assertInertia(fn (Assert $page) => $page
                ->where('mes', now()->format('Y-m'))
                ->where('proximoMes', null));
    }

    public function test_exportacao_csv_da_frequencia(): void
    {
        [$ana] = $this->montarOutubro();
        $mae = $this->criarResponsavel('mae@exemplo.com', $ana);

        $resposta = $this->actingAs($mae)->get('/frequencia/exportar?mes=2026-10');

        $resposta->assertOk()->assertHeader('content-type', 'text/csv; charset=UTF-8');
        $conteudo = $resposta->streamedContent();
        $this->assertStringStartsWith("\xEF\xBB\xBF", $conteudo);

        $linhas = $this->linhasCsv($conteudo);
        $this->assertSame(['Aluno', 'Matrícula', 'Data', 'Situação', 'Entrada', 'Saída', 'Permanência (min)'], $linhas[0]);
        $this->assertSame(['Ana Souza', '1001', '05/10/2026', 'Presente', '07:20', '12:30', '310'], $linhas[1]);
        $this->assertSame('Atrasado', $linhas[2][3]);
        $this->assertSame('Falta', $linhas[3][3]);
    }
}
