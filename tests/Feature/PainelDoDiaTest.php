<?php

namespace Tests\Feature;

use App\Enums\MovimentoEnum;
use App\Enums\ResultadoEnum;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\Concerns\CriaDadosDaEscola;
use Tests\TestCase;

class PainelDoDiaTest extends TestCase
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

    public function test_painel_e_somente_para_administrador(): void
    {
        $ana = $this->criarEstudante('Ana Souza', '1001');
        $mae = $this->criarResponsavel('mae@exemplo.com', $ana);

        $this->actingAs($mae)->get('/painel')->assertForbidden();
        $this->get('/painel')->assertRedirect('/login');
    }

    public function test_painel_separa_quem_esta_na_escola_quem_saiu_atrasados_e_ausentes(): void
    {
        $hoje = now()->format('Y-m-d');
        $ana = $this->criarEstudante('Ana Souza', '1001');      // chegou no horário, ainda na escola
        $beto = $this->criarEstudante('Beto Lima', '1002');     // chegou atrasado, ainda na escola
        $caio = $this->criarEstudante('Caio Dias', '1003');     // entrou e já saiu
        $this->criarEstudante('Dani Alves', '1004');            // ainda sem entrada
        $this->criarEstudante('Edu Inativo', '1005', ['ativo' => false]);

        $this->entrada($ana, "{$hoje} 07:10:00");
        $this->entrada($beto, "{$hoje} 07:55:00");
        $this->entrada($caio, "{$hoje} 07:20:00");
        $this->saida($caio, "{$hoje} 12:00:00");

        $this->actingAs($this->criarAdmin())
            ->get('/painel')
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->where('ehHoje', true)
                ->where('horaLimite', '07:40')
                ->where('contagens.ativos', 4)
                ->where('contagens.presentes', 3)
                ->where('contagens.na_escola', 2)
                ->where('contagens.saiu', 1)
                ->where('contagens.atrasados', 1)
                ->where('contagens.sem_entrada', 1)
                ->where('listas.atrasados.0.nome', 'Beto Lima')
                ->where('listas.sem_entrada.0.nome', 'Dani Alves')
                ->where('listas.saiu.0.nome', 'Caio Dias'));
    }

    public function test_acesso_negado_nao_conta_como_presenca(): void
    {
        $hoje = now()->format('Y-m-d');
        $ana = $this->criarEstudante('Ana Souza', '1001');
        $this->passagem($ana, "{$hoje} 07:10:00", MovimentoEnum::DESCONHECIDO, ResultadoEnum::NEGADO);

        $this->actingAs($this->criarAdmin())
            ->get('/painel')
            ->assertInertia(fn (Assert $page) => $page
                ->where('contagens.presentes', 0)
                ->where('contagens.sem_entrada', 1));
    }

    public function test_data_passada_com_aula_mostra_faltas(): void
    {
        $ana = $this->criarEstudante('Ana Souza', '1001');
        $this->criarEstudante('Beto Lima', '1002');
        $this->entrada($ana, '2026-11-23 07:10:00');

        $this->actingAs($this->criarAdmin())
            ->get('/painel?data=2026-11-23')
            ->assertInertia(fn (Assert $page) => $page
                ->where('ehHoje', false)
                ->where('semAula', false)
                ->where('contagens.presentes', 1)
                ->where('contagens.sem_entrada', 1));
    }

    public function test_dia_sem_movimento_e_tratado_como_sem_aula(): void
    {
        $this->criarEstudante('Ana Souza', '1001');

        // 22/11/2026 é domingo: ninguém passou pela portaria.
        $this->actingAs($this->criarAdmin())
            ->get('/painel?data=2026-11-22')
            ->assertInertia(fn (Assert $page) => $page->where('semAula', true));
    }

    public function test_data_futura_ou_invalida_e_recusada(): void
    {
        $admin = $this->criarAdmin();

        $this->actingAs($admin)->get('/painel?data='.now()->addDays(3)->format('Y-m-d'))->assertSessionHasErrors('data');
        $this->actingAs($admin)->get('/painel?data=abc')->assertSessionHasErrors('data');
    }
}
