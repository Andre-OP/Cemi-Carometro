<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\Concerns\CriaDadosDaEscola;
use Tests\TestCase;

class VinculosTest extends TestCase
{
    use CriaDadosDaEscola;
    use RefreshDatabase;

    public function test_tela_meus_alunos_lista_os_alunos_do_responsavel(): void
    {
        $ana = $this->criarEstudante('Ana Souza', '1001');
        $this->criarEstudante('Beto Lima', '1002');
        $mae = $this->criarResponsavel('mae@exemplo.com', $ana);

        $this->actingAs($mae)
            ->get('/vinculos')
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->has('alunos', 1)
                ->where('alunos.0.nome', 'Ana Souza')
                ->where('alunos.0.removivel', true));
    }

    public function test_administrador_e_redirecionado_da_tela_meus_alunos(): void
    {
        $this->actingAs($this->criarAdmin())->get('/vinculos')->assertRedirect('/estudantes');
    }

    public function test_responsavel_adiciona_outro_filho_com_o_codigo(): void
    {
        $ana = $this->criarEstudante('Ana Souza', '1001');
        $beto = $this->criarEstudante('Beto Souza', '1002');
        $mae = $this->criarResponsavel('mae@exemplo.com', $ana);

        $this->actingAs($mae)
            ->post('/vinculos', ['matricula_aluno' => '1002', 'codigo' => $beto->codigo_vinculo])
            ->assertSessionHasNoErrors()
            ->assertSessionHas('status');

        $this->assertEqualsCanonicalizing(
            [$ana->id, $beto->id],
            $mae->estudantesAcompanhados()->pluck('id')->all()
        );
    }

    public function test_codigo_errado_nao_vincula(): void
    {
        $ana = $this->criarEstudante('Ana Souza', '1001');
        $beto = $this->criarEstudante('Beto Souza', '1002');
        $mae = $this->criarResponsavel('mae@exemplo.com', $ana);

        $this->actingAs($mae)
            ->post('/vinculos', ['matricula_aluno' => '1002', 'codigo' => 'AAAA-BBBB'])
            ->assertSessionHasErrors('codigo');

        $this->assertFalse($mae->estudantesAcompanhados()->contains('id', $beto->id));
    }

    public function test_codigo_de_um_aluno_nao_serve_para_outro(): void
    {
        $ana = $this->criarEstudante('Ana Souza', '1001');
        $beto = $this->criarEstudante('Beto Souza', '1002');
        $mae = $this->criarResponsavel('mae@exemplo.com', $ana);

        $this->actingAs($mae)
            ->post('/vinculos', ['matricula_aluno' => '1002', 'codigo' => $ana->codigo_vinculo])
            ->assertSessionHasErrors('codigo');

        $this->assertFalse($mae->estudantesAcompanhados()->contains('id', $beto->id));
    }

    public function test_adicionar_duas_vezes_nao_duplica_o_vinculo(): void
    {
        $ana = $this->criarEstudante('Ana Souza', '1001');
        $mae = $this->criarResponsavel('mae@exemplo.com', $ana);

        $this->actingAs($mae)
            ->post('/vinculos', ['matricula_aluno' => '1001', 'codigo' => $ana->codigo_vinculo])
            ->assertSessionHasNoErrors();

        $this->assertSame(1, $mae->estudantes()->count());
    }

    public function test_responsavel_remove_um_vinculo_proprio(): void
    {
        $ana = $this->criarEstudante('Ana Souza', '1001');
        $mae = $this->criarResponsavel('mae@exemplo.com', $ana);

        $this->actingAs($mae)->delete("/vinculos/{$ana->id}")->assertSessionHasNoErrors();

        $this->assertSame(0, $mae->estudantes()->count());
    }

    public function test_nao_remove_acesso_que_nao_e_vinculo_de_responsavel(): void
    {
        $ana = $this->criarEstudante('Ana Souza', '1001');
        $contaDoAluno = User::create([
            'name' => $ana->nome,
            'matricula' => $ana->matricula,
            'email' => '1001@cemicruzeiro.edu.br',
            'password' => 'password',
            'estudante_id' => $ana->id,
        ]);

        $this->actingAs($contaDoAluno)->delete("/vinculos/{$ana->id}")->assertSessionHasErrors('vinculo');
    }

    public function test_responsavel_nao_ve_aluno_de_outra_familia(): void
    {
        $ana = $this->criarEstudante('Ana Souza', '1001');
        $beto = $this->criarEstudante('Beto Lima', '1002');
        $mae = $this->criarResponsavel('mae@exemplo.com', $ana);

        $this->actingAs($mae)
            ->delete("/vinculos/{$beto->id}")
            ->assertSessionHasErrors('vinculo');
    }

    public function test_responsavel_liga_e_desliga_o_aviso_por_email(): void
    {
        $mae = $this->criarResponsavel('mae@exemplo.com');
        $this->assertTrue((bool) $mae->fresh()->notificar_email);

        $this->actingAs($mae)->put('/vinculos/preferencias', ['notificar_email' => false])->assertSessionHasNoErrors();
        $this->assertFalse((bool) $mae->fresh()->notificar_email);

        $this->actingAs($mae)->put('/vinculos/preferencias', ['notificar_email' => true])->assertSessionHasNoErrors();
        $this->assertTrue((bool) $mae->fresh()->notificar_email);
    }

    public function test_visitante_nao_acessa_vinculos(): void
    {
        $this->get('/vinculos')->assertRedirect('/login');
    }
}
