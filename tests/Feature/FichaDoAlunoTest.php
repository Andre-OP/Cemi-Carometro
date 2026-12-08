<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\Concerns\CriaDadosDaEscola;
use Tests\TestCase;

class FichaDoAlunoTest extends TestCase
{
    use CriaDadosDaEscola;
    use RefreshDatabase;

    public function test_ficha_e_somente_para_administrador(): void
    {
        $ana = $this->criarEstudante('Ana Souza', '1001');
        $mae = $this->criarResponsavel('mae@exemplo.com', $ana);

        $this->actingAs($mae)->get("/estudantes/{$ana->id}")->assertForbidden();
        $this->actingAs($mae)->put("/estudantes/{$ana->id}", ['nome' => 'Outro', 'ativo' => true])->assertForbidden();
        $this->actingAs($mae)->post("/estudantes/{$ana->id}/codigo")->assertForbidden();
    }

    public function test_ficha_mostra_codigo_responsaveis_e_passagens(): void
    {
        $ana = $this->criarEstudante('Ana Souza', '1001');
        $this->criarResponsavel('mae@exemplo.com', $ana);
        $this->entrada($ana, '2026-11-24 07:10:00');

        $this->actingAs($this->criarAdmin())
            ->get("/estudantes/{$ana->id}")
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->where('estudante.nome', 'Ana Souza')
                ->where('estudante.codigo', substr($ana->codigo_vinculo, 0, 4).'-'.substr($ana->codigo_vinculo, 4))
                ->has('responsaveis', 1)
                ->has('ultimas', 1));
    }

    public function test_codigo_de_vinculo_nunca_aparece_na_lista_de_estudantes(): void
    {
        $ana = $this->criarEstudante('Ana Souza', '1001');

        $resposta = $this->actingAs($this->criarAdmin())->get('/estudantes')->assertOk();

        $this->assertStringNotContainsString($ana->codigo_vinculo, $resposta->getContent());
    }

    public function test_administrador_atualiza_os_dados_do_aluno_e_o_nome_da_conta_dele(): void
    {
        $ana = $this->criarEstudante('Ana Souza', '1001');
        $contaDoAluno = User::create([
            'name' => 'Ana Souza',
            'matricula' => '1001',
            'email' => '1001@cemicruzeiro.edu.br',
            'password' => 'password',
            'estudante_id' => $ana->id,
        ]);

        $this->actingAs($this->criarAdmin())
            ->put("/estudantes/{$ana->id}", ['nome' => 'Ana Maria Souza', 'serie' => '2', 'turma' => 'b', 'ativo' => true])
            ->assertSessionHasNoErrors();

        $ana->refresh();
        $this->assertSame('Ana Maria Souza', $ana->nome);
        $this->assertSame('2', $ana->serie);
        $this->assertSame('B', $ana->turma);
        $this->assertSame('Ana Maria Souza', $contaDoAluno->fresh()->name);
    }

    public function test_dados_invalidos_sao_recusados(): void
    {
        $ana = $this->criarEstudante('Ana Souza', '1001');

        $this->actingAs($this->criarAdmin())
            ->put("/estudantes/{$ana->id}", ['nome' => '', 'serie' => '9', 'turma' => '12', 'ativo' => true])
            ->assertSessionHasErrors(['nome', 'serie', 'turma']);

        $this->assertSame('Ana Souza', $ana->fresh()->nome);
    }

    public function test_gerar_novo_codigo_invalida_o_anterior(): void
    {
        $ana = $this->criarEstudante('Ana Souza', '1001');
        $antigo = $ana->codigo_vinculo;

        $this->actingAs($this->criarAdmin())->post("/estudantes/{$ana->id}/codigo")->assertSessionHas('status');

        $novo = $ana->fresh()->codigo_vinculo;
        $this->assertNotSame($antigo, $novo);

        $this->post('/logout');
        $this->post('/register', [
            'name' => 'Maria', 'email' => 'maria@exemplo.com',
            'password' => 'senha-segura-123', 'password_confirmation' => 'senha-segura-123',
            'matricula_aluno' => '1001', 'codigo' => $antigo,
        ])->assertSessionHasErrors('codigo');
    }

    public function test_administrador_vincula_e_desvincula_responsavel_por_email(): void
    {
        $ana = $this->criarEstudante('Ana Souza', '1001');
        $mae = $this->criarResponsavel('mae@exemplo.com');
        $admin = $this->criarAdmin();

        $this->actingAs($admin)
            ->post("/estudantes/{$ana->id}/responsaveis", ['email' => 'MAE@exemplo.com'])
            ->assertSessionHasNoErrors();
        $this->assertTrue($mae->estudantes()->whereKey($ana->id)->exists());

        $this->actingAs($admin)
            ->delete("/estudantes/{$ana->id}/responsaveis/{$mae->id}")
            ->assertSessionHasNoErrors();
        $this->assertFalse($mae->estudantes()->whereKey($ana->id)->exists());
    }

    public function test_vincular_email_sem_conta_mostra_erro(): void
    {
        $ana = $this->criarEstudante('Ana Souza', '1001');

        $this->actingAs($this->criarAdmin())
            ->post("/estudantes/{$ana->id}/responsaveis", ['email' => 'ninguem@exemplo.com'])
            ->assertSessionHasErrors('email');
    }

    public function test_nao_vincula_conta_de_administrador_como_responsavel(): void
    {
        $ana = $this->criarEstudante('Ana Souza', '1001');
        $admin = $this->criarAdmin();

        $this->actingAs($admin)
            ->post("/estudantes/{$ana->id}/responsaveis", ['email' => $admin->email])
            ->assertSessionHasErrors('email');
    }

    public function test_cadastro_de_estudante_pela_secretaria_devolve_o_codigo_de_vinculo(): void
    {
        $resposta = $this->actingAs($this->criarAdmin())->post('/estudantes/cadastro', [
            'nome' => 'Carlos Pereira',
            'matricula' => '2002',
            'serie' => '1',
            'turma' => 'C',
        ]);

        $resposta->assertSessionHas('credenciais');
        $codigo = session('credenciais')['codigo'];
        $this->assertMatchesRegularExpression('/^[A-Z2-9]{4}-[A-Z2-9]{4}$/', $codigo);
    }
}
