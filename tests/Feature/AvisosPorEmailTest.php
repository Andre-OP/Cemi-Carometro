<?php

namespace Tests\Feature;

use App\Models\Estudante;
use App\Models\User;
use App\Notifications\MovimentacaoRegistrada;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Notification;
use Tests\Concerns\CriaDadosDaEscola;
use Tests\TestCase;

/**
 * Aviso por e-mail aos responsáveis quando o sync importa uma passagem NOVA e RECENTE.
 */
class AvisosPorEmailTest extends TestCase
{
    use CriaDadosDaEscola;
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        putenv('WSL_HOST_IP=127.0.0.1');
        Notification::fake();
    }

    protected function tearDown(): void
    {
        putenv('WSL_HOST_IP');

        parent::tearDown();
    }

    private function fingirInControl(Estudante $aluno, int $minutosAtras, int $status = 1, int $id = 500): void
    {
        $evento = [
            'id' => $id,
            'data_evento' => now()->subMinutes($minutosAtras)->getTimestamp() * 1000,
            'pessoa_nome' => $aluno->nome,
            'matricula' => $aluno->matricula,
            'status' => $status,
            'ponto_acesso_nome' => 'Portaria Principal',
        ];

        Http::fake([
            '*/v1/auth/*' => Http::response(['token' => 'abc123']),
            '*/v1/evento*' => Http::response(['data' => [$evento]]),
        ]);
    }

    public function test_desligado_nao_envia_nada(): void
    {
        config(['escola.notificar_email' => false]);

        $ana = $this->criarEstudante('Ana Souza', '1001');
        $this->criarResponsavel('mae@exemplo.com', $ana);
        $this->fingirInControl($ana, 2);

        $this->artisan('incontrol:sync')->assertSuccessful();

        Notification::assertNothingSent();
    }

    public function test_avisa_o_responsavel_vinculado_quando_ligado(): void
    {
        config(['escola.notificar_email' => true]);
        $ana = $this->criarEstudante('Ana Souza', '1001');
        $mae = $this->criarResponsavel('mae@exemplo.com', $ana);
        $this->fingirInControl($ana, 2);

        $this->artisan('incontrol:sync')->assertSuccessful();

        Notification::assertSentTo($mae, MovimentacaoRegistrada::class, function (MovimentacaoRegistrada $aviso) {
            return $aviso->aluno === 'Ana Souza' && $aviso->movimento === 'Entrada';
        });
        Notification::assertCount(1);
    }

    public function test_nao_avisa_quem_desligou_os_avisos(): void
    {
        config(['escola.notificar_email' => true]);
        $ana = $this->criarEstudante('Ana Souza', '1001');
        $mae = $this->criarResponsavel('mae@exemplo.com', $ana);
        $mae->update(['notificar_email' => false]);
        $this->fingirInControl($ana, 2);

        $this->artisan('incontrol:sync')->assertSuccessful();

        Notification::assertNothingSent();
    }

    public function test_nao_avisa_a_conta_do_proprio_aluno_nem_administradores(): void
    {
        config(['escola.notificar_email' => true]);
        $ana = $this->criarEstudante('Ana Souza', '1001');
        User::create([
            'name' => 'Ana Souza',
            'matricula' => '1001',
            'email' => '1001@cemicruzeiro.edu.br',
            'password' => 'password',
            'estudante_id' => $ana->id,
        ]);
        $this->criarAdmin();
        $this->fingirInControl($ana, 2);

        $this->artisan('incontrol:sync')->assertSuccessful();

        Notification::assertNothingSent();
    }

    public function test_conta_antiga_de_responsavel_com_a_matricula_do_aluno_tambem_e_avisada(): void
    {
        config(['escola.notificar_email' => true]);
        $ana = $this->criarEstudante('Ana Souza', '1001');
        $antiga = User::create([
            'name' => 'Mãe da Ana',
            'matricula' => '1001',
            'email' => 'mae.antiga@exemplo.com',
            'password' => 'password',
        ]);
        $this->fingirInControl($ana, 2);

        $this->artisan('incontrol:sync')->assertSuccessful();

        Notification::assertSentTo($antiga, MovimentacaoRegistrada::class);
    }

    public function test_nao_avisa_sobre_passagem_antiga(): void
    {
        config(['escola.notificar_email' => true]);
        $ana = $this->criarEstudante('Ana Souza', '1001');
        $this->criarResponsavel('mae@exemplo.com', $ana);
        $this->fingirInControl($ana, 180);

        $this->artisan('incontrol:sync')->assertSuccessful();

        Notification::assertNothingSent();
    }

    public function test_nao_avisa_sobre_acesso_negado(): void
    {
        config(['escola.notificar_email' => true]);
        $ana = $this->criarEstudante('Ana Souza', '1001');
        $this->criarResponsavel('mae@exemplo.com', $ana);
        $this->fingirInControl($ana, 2, status: 0);

        $this->artisan('incontrol:sync')->assertSuccessful();

        Notification::assertNothingSent();
    }

    public function test_rodar_o_sync_de_novo_nao_repete_o_aviso(): void
    {
        config(['escola.notificar_email' => true]);
        $ana = $this->criarEstudante('Ana Souza', '1001');
        $this->criarResponsavel('mae@exemplo.com', $ana);
        $this->fingirInControl($ana, 2);

        $this->artisan('incontrol:sync')->assertSuccessful();
        $this->artisan('incontrol:sync')->assertSuccessful();

        Notification::assertCount(1);
    }

    public function test_conteudo_do_email(): void
    {
        $mae = $this->criarResponsavel('mae@exemplo.com');
        $aviso = new MovimentacaoRegistrada('Ana Souza', 'Saída', '2026-11-24 12:30:00', 'Portaria Principal');

        $email = $aviso->toMail($mae);

        $this->assertStringContainsString('Ana Souza saiu da escola às 12:30', $email->subject);
        $this->assertSame(['mail'], $aviso->via($mae));
    }
}
