<?php

namespace Tests\Feature;

use App\Models\Estudante;
use App\Models\User;
use App\Support\CodigoVinculo;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\CriaDadosDaEscola;
use Tests\TestCase;

class CadastroResponsavelTest extends TestCase
{
    use CriaDadosDaEscola;
    use RefreshDatabase;

    private function dados(Estudante $aluno, array $extra = []): array
    {
        return array_merge([
            'name' => 'Maria Souza',
            'email' => 'maria@exemplo.com',
            'password' => 'senha-segura-123',
            'password_confirmation' => 'senha-segura-123',
            'matricula_aluno' => $aluno->matricula,
            'codigo' => $aluno->codigo_vinculo,
        ], $extra);
    }

    public function test_todo_estudante_nasce_com_codigo_de_vinculo_unico(): void
    {
        $ana = $this->criarEstudante('Ana Souza', '1001');
        $beto = $this->criarEstudante('Beto Lima', '1002');

        $this->assertSame(8, strlen($ana->codigo_vinculo));
        $this->assertNotSame($ana->codigo_vinculo, $beto->codigo_vinculo);
    }

    public function test_tela_de_cadastro_abre_para_visitante(): void
    {
        $this->get('/register')->assertOk();
    }

    public function test_responsavel_cria_conta_com_matricula_e_codigo_corretos(): void
    {
        $ana = $this->criarEstudante('Ana Souza', '1001');

        $this->post('/register', $this->dados($ana))->assertRedirect('/');

        $this->assertAuthenticated();
        $responsavel = User::where('email', 'maria@exemplo.com')->firstOrFail();
        $this->assertFalse((bool) $responsavel->is_admin);
        $this->assertStringStartsWith('RESP-', $responsavel->matricula);
        $this->assertTrue($responsavel->estudantes()->whereKey($ana->id)->exists());
        $this->assertTrue($responsavel->estudantesAcompanhados()->contains('id', $ana->id));
    }

    public function test_codigo_aceita_minusculas_e_hifen(): void
    {
        $ana = $this->criarEstudante('Ana Souza', '1001');
        $digitado = strtolower(CodigoVinculo::formatar($ana->codigo_vinculo));

        $this->post('/register', $this->dados($ana, ['codigo' => $digitado]))->assertRedirect('/');

        $this->assertAuthenticated();
    }

    public function test_codigo_errado_nao_cria_conta(): void
    {
        $ana = $this->criarEstudante('Ana Souza', '1001');

        $this->post('/register', $this->dados($ana, ['codigo' => 'AAAA-BBBB']))
            ->assertSessionHasErrors('codigo');

        $this->assertGuest();
        $this->assertDatabaseMissing('users', ['email' => 'maria@exemplo.com']);
    }

    public function test_matricula_inexistente_da_a_a_mesma_mensagem_do_codigo_errado(): void
    {
        $ana = $this->criarEstudante('Ana Souza', '1001');

        $semAluno = $this->post('/register', $this->dados($ana, ['matricula_aluno' => '999999']));
        $erroMatricula = session('errors')->first('codigo');

        $semCodigo = $this->post('/register', $this->dados($ana, ['codigo' => 'AAAA-BBBB']));
        $erroCodigo = session('errors')->first('codigo');

        $semAluno->assertSessionHasErrors('codigo');
        $semCodigo->assertSessionHasErrors('codigo');
        $this->assertSame($erroMatricula, $erroCodigo);
    }

    public function test_aluno_inativo_nao_aceita_novos_vinculos(): void
    {
        $ana = $this->criarEstudante('Ana Souza', '1001', ['ativo' => false]);

        $this->post('/register', $this->dados($ana))->assertSessionHasErrors('codigo');

        $this->assertGuest();
    }

    public function test_email_ja_cadastrado_e_recusado(): void
    {
        $ana = $this->criarEstudante('Ana Souza', '1001');
        $this->criarResponsavel('maria@exemplo.com');

        $this->post('/register', $this->dados($ana))->assertSessionHasErrors('email');
    }

    public function test_senha_curta_ou_sem_confirmacao_e_recusada(): void
    {
        $ana = $this->criarEstudante('Ana Souza', '1001');

        $this->post('/register', $this->dados($ana, ['password' => '123', 'password_confirmation' => '123']))
            ->assertSessionHasErrors('password');
        $this->post('/register', $this->dados($ana, ['password_confirmation' => 'outra-senha-123']))
            ->assertSessionHasErrors('password');

        $this->assertGuest();
    }

    public function test_cadastro_nao_permite_virar_administrador(): void
    {
        $ana = $this->criarEstudante('Ana Souza', '1001');

        $this->post('/register', $this->dados($ana, ['is_admin' => true]))->assertRedirect('/');

        $this->assertFalse((bool) User::where('email', 'maria@exemplo.com')->value('is_admin'));
    }

    public function test_responsavel_entra_com_o_email_depois_de_cadastrado(): void
    {
        $ana = $this->criarEstudante('Ana Souza', '1001');
        $this->post('/register', $this->dados($ana));
        $this->post('/logout');

        $this->post('/login', ['identifier' => 'maria@exemplo.com', 'password' => 'senha-segura-123'])
            ->assertRedirect();

        $this->assertAuthenticated();
    }

    public function test_cadastro_tem_limite_de_tentativas_por_minuto(): void
    {
        $ana = $this->criarEstudante('Ana Souza', '1001');

        for ($i = 0; $i < 10; $i++) {
            $this->post('/register', $this->dados($ana, ['codigo' => 'AAAA-BBBB']));
        }

        $this->post('/register', $this->dados($ana, ['codigo' => 'AAAA-BBBB']))->assertStatus(429);
    }
}
