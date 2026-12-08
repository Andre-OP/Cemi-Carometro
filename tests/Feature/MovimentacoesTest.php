<?php

namespace Tests\Feature;

use App\Enums\MovimentoEnum;
use App\Enums\ResultadoEnum;
use App\Http\Controllers\MovimentacaoController;
use App\Models\AcessoLog;
use App\Models\Estudante;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class MovimentacoesTest extends TestCase
{
    use RefreshDatabase;

    private int $proximoIdIncontrol = 0;

    private function criarEstudante(string $nome, string $matricula): Estudante
    {
        return Estudante::create([
            'nome' => $nome,
            'matricula' => $matricula,
            'serie' => '1',
            'turma' => 'A',
        ]);
    }

    private function criarConta(string $nome, string $matricula, bool $admin = false): User
    {
        return User::create([
            'name' => $nome,
            'matricula' => $matricula,
            'email' => "{$matricula}@cemicruzeiro.edu.br",
            'password' => 'password',
            'is_admin' => $admin,
        ]);
    }

    private function registrarAcesso(
        Estudante $estudante,
        MovimentoEnum $movimento,
        string $quando = '2026-11-24 07:10:00',
        ResultadoEnum $resultado = ResultadoEnum::LIBERADO,
    ): AcessoLog {
        return AcessoLog::create([
            'incontrol_id' => ++$this->proximoIdIncontrol,
            'data_hora' => $quando,
            'usuario' => $estudante->nome,
            'matricula' => $estudante->matricula,
            'maquina' => 'Portaria',
            'movimento' => $movimento,
            'resultado' => $resultado,
            'aluno_id' => $estudante->id,
        ]);
    }

    // ---- API /api/acessos -------------------------------------------------

    public function test_visitante_nao_acessa_a_api_de_acessos(): void
    {
        $this->getJson('/api/acessos')->assertUnauthorized();
    }

    public function test_aluno_ve_somente_as_proprias_movimentacoes(): void
    {
        $ana = $this->criarEstudante('Ana Souza', '1001');
        $beto = $this->criarEstudante('Beto Lima', '1002');
        $conta = $this->criarConta($ana->nome, $ana->matricula);

        $this->registrarAcesso($ana, MovimentoEnum::ENTRADA, '2026-11-24 07:10:00');
        $this->registrarAcesso($ana, MovimentoEnum::SAIDA, '2026-11-24 12:30:00');
        $this->registrarAcesso($beto, MovimentoEnum::ENTRADA, '2026-11-24 07:20:00');

        $this->actingAs($conta)
            ->getJson('/api/acessos')
            ->assertOk()
            ->assertJsonPath('total', 2)
            ->assertJsonMissing(['matricula' => '1002']);
    }

    public function test_administrador_ve_todas_as_movimentacoes(): void
    {
        $ana = $this->criarEstudante('Ana Souza', '1001');
        $beto = $this->criarEstudante('Beto Lima', '1002');
        $admin = $this->criarConta('Administrador', '9000', admin: true);

        $this->registrarAcesso($ana, MovimentoEnum::ENTRADA);
        $this->registrarAcesso($beto, MovimentoEnum::ENTRADA);

        $this->actingAs($admin)
            ->getJson('/api/acessos')
            ->assertOk()
            ->assertJsonPath('total', 2);
    }

    public function test_responsavel_vinculado_ve_somente_os_filhos_vinculados(): void
    {
        $ana = $this->criarEstudante('Ana Souza', '1001');
        $beto = $this->criarEstudante('Beto Lima', '1002');
        $responsavel = $this->criarConta('Mãe da Ana', '5555');
        $responsavel->estudantes()->attach($ana->id);

        $this->registrarAcesso($ana, MovimentoEnum::ENTRADA);
        $this->registrarAcesso($beto, MovimentoEnum::ENTRADA);

        $this->actingAs($responsavel)
            ->getJson('/api/acessos')
            ->assertOk()
            ->assertJsonPath('total', 1)
            ->assertJsonMissing(['matricula' => '1002']);
    }

    public function test_conta_sem_aluno_nao_ve_movimentacoes_de_ninguem(): void
    {
        $ana = $this->criarEstudante('Ana Souza', '1001');
        $estranho = $this->criarConta('Sem vínculo', '7777');

        $this->registrarAcesso($ana, MovimentoEnum::ENTRADA);

        $this->actingAs($estranho)
            ->getJson('/api/acessos')
            ->assertOk()
            ->assertJsonPath('total', 0);
    }

    // ---- Telas -------------------------------------------------------------

    public function test_tela_inicial_abre_para_aluno_e_para_administrador(): void
    {
        $ana = $this->criarEstudante('Ana Souza', '1001');
        $this->registrarAcesso($ana, MovimentoEnum::ENTRADA);

        $this->actingAs($this->criarConta($ana->nome, $ana->matricula))->get('/')->assertOk();
        $this->actingAs($this->criarConta('Administrador', '9000', admin: true))->get('/')->assertOk();
    }

    public function test_filtros_validos_sao_aceitos(): void
    {
        $admin = $this->criarConta('Administrador', '9000', admin: true);
        $ana = $this->criarEstudante('Ana Souza', '1001');
        $this->registrarAcesso($ana, MovimentoEnum::SAIDA, '2026-11-24 12:30:00');

        $consulta = http_build_query([
            'busca' => 'Ana',
            'de' => '2026-11-01',
            'ate' => '2026-11-30',
            'movimento' => 'Saída',
        ]);

        $this->actingAs($admin)->get("/?{$consulta}")->assertOk();
    }

    public function test_filtro_com_data_invalida_volta_com_erro(): void
    {
        $admin = $this->criarConta('Administrador', '9000', admin: true);

        $this->actingAs($admin)
            ->get('/?de=isso-nao-e-data')
            ->assertSessionHasErrors('de');
    }

    public function test_lista_de_estudantes_e_somente_para_administrador(): void
    {
        $this->criarEstudante('Ana Souza', '1001');

        $this->actingAs($this->criarConta('Aluno', '1001'))->get('/estudantes')->assertForbidden();
        $this->actingAs($this->criarConta('Administrador', '9000', admin: true))->get('/estudantes')->assertOk();
    }

    public function test_leitor_de_qr_code_e_somente_para_administrador(): void
    {
        $this->actingAs($this->criarConta('Aluno', '1001'))->get('/verificador')->assertForbidden();
        $this->actingAs($this->criarConta('Administrador', '9000', admin: true))->get('/verificador')->assertOk();
    }

    // ---- Resumo do dia -------------------------------------------------------

    public function test_resumo_do_dia_mostra_entrada_saida_e_situacao_do_aluno(): void
    {
        $hoje = now()->format('Y-m-d');
        $ana = $this->criarEstudante('Ana Souza', '1001');
        $conta = $this->criarConta($ana->nome, $ana->matricula);
        $controller = new MovimentacaoController();

        // Ainda sem registros hoje.
        $resumo = $controller->resumoDoDia($conta);
        $this->assertSame('alunos', $resumo['tipo']);
        $this->assertSame('sem_registro', $resumo['alunos'][0]['situacao']);

        // Entrou.
        $this->registrarAcesso($ana, MovimentoEnum::ENTRADA, "{$hoje} 07:10:00");
        $resumo = $controller->resumoDoDia($conta);
        $this->assertSame('07:10', $resumo['alunos'][0]['entrada']);
        $this->assertNull($resumo['alunos'][0]['saida']);
        $this->assertSame('na_escola', $resumo['alunos'][0]['situacao']);

        // Saiu.
        $this->registrarAcesso($ana, MovimentoEnum::SAIDA, "{$hoje} 12:30:00");
        $resumo = $controller->resumoDoDia($conta);
        $this->assertSame('12:30', $resumo['alunos'][0]['saida']);
        $this->assertSame('saiu', $resumo['alunos'][0]['situacao']);
    }

    public function test_resumo_do_dia_do_administrador_conta_entradas_saidas_e_negados(): void
    {
        $hoje = now()->format('Y-m-d');
        $admin = $this->criarConta('Administrador', '9000', admin: true);
        $ana = $this->criarEstudante('Ana Souza', '1001');
        $beto = $this->criarEstudante('Beto Lima', '1002');

        $this->registrarAcesso($ana, MovimentoEnum::ENTRADA, "{$hoje} 07:10:00");
        $this->registrarAcesso($beto, MovimentoEnum::ENTRADA, "{$hoje} 07:20:00");
        $this->registrarAcesso($ana, MovimentoEnum::SAIDA, "{$hoje} 12:30:00");
        $this->registrarAcesso($beto, MovimentoEnum::DESCONHECIDO, "{$hoje} 07:25:00", ResultadoEnum::NEGADO);
        // Ontem não entra no resumo de hoje.
        $this->registrarAcesso($ana, MovimentoEnum::ENTRADA, now()->subDay()->format('Y-m-d').' 07:00:00');

        $resumo = (new MovimentacaoController())->resumoDoDia($admin);

        $this->assertSame('geral', $resumo['tipo']);
        $this->assertSame(4, $resumo['total']);
        $this->assertSame(2, $resumo['entradas']);
        $this->assertSame(1, $resumo['saidas']);
        $this->assertSame(1, $resumo['negados']);
    }
}
