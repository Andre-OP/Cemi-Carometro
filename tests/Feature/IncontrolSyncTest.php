<?php

namespace Tests\Feature;

use App\Enums\MovimentoEnum;
use App\Enums\ResultadoEnum;
use App\Models\AcessoLog;
use App\Models\Estudante;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

/**
 * Testa "php artisan incontrol:sync" com o InControl simulado (Http::fake):
 * nenhuma conexão de rede real é feita.
 */
class IncontrolSyncTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        // Dentro do Sail o comando exige WSL_HOST_IP; aqui qualquer IP válido serve.
        putenv('WSL_HOST_IP=127.0.0.1');
    }

    protected function tearDown(): void
    {
        putenv('WSL_HOST_IP');

        parent::tearDown();
    }

    private function evento(int $id, string $quando, string $nome, string $matricula, int $status = 1): array
    {
        return [
            'id' => $id,
            'data_evento' => Carbon::parse($quando, 'America/Sao_Paulo')->getTimestamp() * 1000,
            'pessoa_nome' => $nome,
            'matricula' => $matricula,
            'status' => $status,
            'ponto_acesso_nome' => 'Portaria Principal',
        ];
    }

    private function fingirInControl(array $eventos): void
    {
        Http::fake([
            '*/v1/auth/*' => Http::response(['token' => 'abc123']),
            '*/v1/evento*' => Http::response(['data' => $eventos]),
        ]);
    }

    public function test_sync_grava_eventos_liga_ao_estudante_e_alterna_entrada_e_saida(): void
    {
        $ana = Estudante::create(['nome' => 'Ana Souza', 'matricula' => '1001', 'serie' => '1', 'turma' => 'A']);

        $this->fingirInControl([
            $this->evento(11, '2026-11-24 12:30:00', 'Ana Souza', '1001'),
            $this->evento(10, '2026-11-24 07:10:00', 'Ana Souza', '1001'),
            $this->evento(12, '2026-11-24 07:15:00', 'Visitante Novo', '9999', 0),
        ]);

        $this->artisan('incontrol:sync')->assertSuccessful();

        $entrada = AcessoLog::where('incontrol_id', 10)->first();
        $this->assertSame('2026-11-24 07:10:00', $entrada->data_hora);
        $this->assertSame(MovimentoEnum::ENTRADA, $entrada->movimento);
        $this->assertSame(ResultadoEnum::LIBERADO, $entrada->resultado);
        $this->assertEquals($ana->id, $entrada->aluno_id);
        $this->assertSame('Portaria Principal', $entrada->maquina);

        $saida = AcessoLog::where('incontrol_id', 11)->first();
        $this->assertSame(MovimentoEnum::SAIDA, $saida->movimento);
        $this->assertEquals($ana->id, $saida->aluno_id);

        // Matrícula desconhecida: o estudante é criado e o acesso negado fica registrado.
        $this->assertDatabaseHas('estudantes', ['matricula' => '9999', 'nome' => 'Visitante Novo']);
        $negado = AcessoLog::where('incontrol_id', 12)->first();
        $this->assertSame(ResultadoEnum::NEGADO, $negado->resultado);
        $this->assertEquals(Estudante::where('matricula', '9999')->value('id'), $negado->aluno_id);
    }

    public function test_sync_pode_rodar_varias_vezes_sem_duplicar_registros(): void
    {
        $this->fingirInControl([
            $this->evento(10, '2026-11-24 07:10:00', 'Ana Souza', '1001'),
            $this->evento(11, '2026-11-24 12:30:00', 'Ana Souza', '1001'),
        ]);

        $this->artisan('incontrol:sync')->assertSuccessful();
        $this->artisan('incontrol:sync')->assertSuccessful();

        $this->assertSame(2, AcessoLog::count());
        $this->assertSame(MovimentoEnum::ENTRADA, AcessoLog::where('incontrol_id', 10)->first()->movimento);
        $this->assertSame(MovimentoEnum::SAIDA, AcessoLog::where('incontrol_id', 11)->first()->movimento);
    }

    public function test_sync_usa_as_credenciais_configuradas(): void
    {
        config([
            'services.incontrol.username' => 'leitor',
            'services.incontrol.password' => 'segredo',
        ]);
        $this->fingirInControl([]);

        $this->artisan('incontrol:sync')->assertSuccessful();

        Http::assertSent(fn ($request) => str_contains($request->url(), '/v1/auth/')
            && $request['username'] === 'leitor'
            && $request['password'] === 'segredo');
    }

    public function test_sync_falha_quando_o_login_e_recusado(): void
    {
        Http::fake(['*/v1/auth/*' => Http::response([], 401)]);

        $this->artisan('incontrol:sync')->assertFailed();

        $this->assertSame(0, AcessoLog::count());
    }

    public function test_acesso_negado_nao_altera_a_alternancia_de_entrada_e_saida(): void
    {
        $this->fingirInControl([
            $this->evento(20, '2026-11-24 07:00:00', 'Ana Souza', '1001'),
            $this->evento(21, '2026-11-24 07:05:00', 'Ana Souza', '1001', 0),
            $this->evento(22, '2026-11-24 12:30:00', 'Ana Souza', '1001'),
        ]);

        $this->artisan('incontrol:sync')->assertSuccessful();

        $this->assertSame(MovimentoEnum::ENTRADA, AcessoLog::where('incontrol_id', 20)->first()->movimento);
        // O negado fica no histórico, mas não é "entrada" nem "saída".
        $negado = AcessoLog::where('incontrol_id', 21)->first();
        $this->assertSame(MovimentoEnum::DESCONHECIDO, $negado->movimento);
        $this->assertSame(ResultadoEnum::NEGADO, $negado->resultado);
        // O próximo liberado continua sendo a SAÍDA (e não uma nova entrada).
        $this->assertSame(MovimentoEnum::SAIDA, AcessoLog::where('incontrol_id', 22)->first()->movimento);
    }

    public function test_negado_antes_da_primeira_passagem_nao_vira_entrada(): void
    {
        $this->fingirInControl([
            $this->evento(30, '2026-11-24 07:00:00', 'Ana Souza', '1001', 0),
            $this->evento(31, '2026-11-24 07:02:00', 'Ana Souza', '1001'),
        ]);

        $this->artisan('incontrol:sync')->assertSuccessful();

        $this->assertSame(MovimentoEnum::DESCONHECIDO, AcessoLog::where('incontrol_id', 30)->first()->movimento);
        $this->assertSame(MovimentoEnum::ENTRADA, AcessoLog::where('incontrol_id', 31)->first()->movimento);
    }
}
