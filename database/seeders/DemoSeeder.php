<?php

namespace Database\Seeders;

use App\Enums\MovimentoEnum;
use App\Enums\ResultadoEnum;
use App\Models\AcessoLog;
use App\Models\Estudante;
use App\Models\User;
use App\Support\CodigoVinculo;
use Carbon\Carbon;
use Illuminate\Database\Seeder;

/**
 * Dados de demonstração para conhecer o sistema (alunos, responsáveis e ~2 semanas
 * de entradas/saídas com atrasos e faltas). NÃO roda junto com "db:seed": é explícito.
 *
 *   ./vendor/bin/sail artisan migrate:fresh --seed
 *   ./vendor/bin/sail artisan db:seed --class=DemoSeeder
 *
 * Só roda em ambiente local e com o banco de alunos vazio, para nunca misturar
 * dados de teste com os dados reais da escola.
 */
class DemoSeeder extends Seeder
{
    private const SENHA_DEMO = 'demo12345';

    // Fora da faixa de IDs reais do InControl.
    private const BASE_INCONTROL_ID = 9_000_000_000;

    private int $contadorEvento = 0;

    public function run(): void
    {
        if (! app()->environment('local', 'testing')) {
            $this->command?->error('DemoSeeder só pode rodar em ambiente local (APP_ENV=local).');

            return;
        }

        if (Estudante::query()->exists()) {
            $this->command?->error('Já existem alunos cadastrados. Use "migrate:fresh --seed" para começar de um banco vazio e rode o DemoSeeder em seguida.');

            return;
        }

        mt_srand(2026); // mesmos dados a cada execução

        $nomes = [
            ['Ana Souza', '1', 'A'], ['Beto Lima', '1', 'A'], ['Carla Dias', '1', 'B'],
            ['Daniel Alves', '1', 'B'], ['Elisa Rocha', '2', 'A'], ['Fábio Nunes', '2', 'A'],
            ['Gabriela Melo', '2', 'B'], ['Heitor Campos', '2', 'B'], ['Isabela Prado', '3', 'A'],
            ['João Pedro Reis', '3', 'A'], ['Karina Teles', '3', 'B'], ['Lucas Moura', '3', 'B'],
        ];

        $alunos = [];
        foreach ($nomes as $indice => [$nome, $serie, $turma]) {
            $alunos[] = Estudante::create([
                'nome' => $nome,
                'matricula' => (string) (20260001 + $indice),
                'serie' => $serie,
                'turma' => $turma,
                'ativo' => true,
            ]);
        }

        $this->criarResponsaveis($alunos);
        $this->criarPassagens($alunos);

        $this->command?->info('Dados de demonstração criados.');
        $this->command?->table(
            ['Acesso', 'E-mail', 'Senha'],
            [
                ['Responsável (2 filhos)', 'mae.ana@demo.test', self::SENHA_DEMO],
                ['Responsável (1 filho)', 'pai.beto@demo.test', self::SENHA_DEMO],
                ['Administrador', '(matrícula 211020992)', 'senha123 (UserSeeder)'],
            ]
        );
        $this->command?->line('Código de vínculo da Ana (para testar /register): '.CodigoVinculo::formatar($alunos[0]->codigo_vinculo).' — matrícula '.$alunos[0]->matricula);
    }

    /** @param  array<int, Estudante>  $alunos */
    private function criarResponsaveis(array $alunos): void
    {
        $mae = User::create([
            'name' => 'Marina Souza',
            'matricula' => User::matriculaInterna(),
            'email' => 'mae.ana@demo.test',
            'password' => self::SENHA_DEMO,
            'is_admin' => false,
        ]);
        $mae->estudantes()->attach([$alunos[0]->id, $alunos[4]->id]); // Ana e Elisa (irmãs)

        $pai = User::create([
            'name' => 'Paulo Lima',
            'matricula' => User::matriculaInterna(),
            'email' => 'pai.beto@demo.test',
            'password' => self::SENHA_DEMO,
            'is_admin' => false,
        ]);
        $pai->estudantes()->attach($alunos[1]->id);
    }

    /** @param  array<int, Estudante>  $alunos */
    private function criarPassagens(array $alunos): void
    {
        $hoje = Carbon::now();

        // Dias úteis: os 10 anteriores a hoje + hoje (se for dia útil).
        $dias = [];
        for ($d = 14; $d >= 0; $d--) {
            $dia = $hoje->copy()->subDays($d)->startOfDay();
            if ($dia->isWeekday()) {
                $dias[] = $dia;
            }
        }
        $dias = array_slice($dias, -11);

        foreach ($dias as $dia) {
            $ehHoje = $dia->isSameDay($hoje);

            foreach ($alunos as $indice => $aluno) {
                $sorteio = mt_rand(1, 100);

                if (! $ehHoje && $sorteio <= 8) {
                    continue; // faltou
                }
                if ($ehHoje && $sorteio <= 25) {
                    continue; // ainda não chegou (ou faltou)
                }

                $atrasado = $sorteio > 88;
                $entrada = $dia->copy()->setTime(7, 0)->addMinutes(
                    $atrasado ? mt_rand(45, 95) : mt_rand(5, 38)
                );

                if ($ehHoje && $entrada->greaterThan($hoje)) {
                    continue; // ainda não aconteceu
                }

                $this->registrar($aluno, $entrada, MovimentoEnum::ENTRADA);

                $saida = $dia->copy()->setTime(12, 25)->addMinutes(mt_rand(0, 20));
                if (($ehHoje && $saida->greaterThan($hoje)) || ($ehHoje && $indice % 3 === 0)) {
                    continue; // ainda está na escola
                }

                $this->registrar($aluno, $saida, MovimentoEnum::SAIDA);
            }

            // Um acesso negado por dia (cartão de visitante/ex-aluno): aparece só no histórico.
            $visitante = $dia->copy()->setTime(7, 15);
            if (! $ehHoje || $visitante->lessThan($hoje)) {
                AcessoLog::create([
                    'incontrol_id' => self::BASE_INCONTROL_ID + (++$this->contadorEvento),
                    'data_hora' => $visitante->format('Y-m-d H:i:s'),
                    'usuario' => 'Visitante',
                    'maquina' => 'Portaria Principal',
                    'matricula' => null,
                    'movimento' => MovimentoEnum::DESCONHECIDO,
                    'resultado' => ResultadoEnum::NEGADO,
                    'aluno_id' => null,
                ]);
            }
        }
    }

    private function registrar(Estudante $aluno, Carbon $quando, MovimentoEnum $movimento): void
    {
        AcessoLog::create([
            'incontrol_id' => self::BASE_INCONTROL_ID + (++$this->contadorEvento),
            'data_hora' => $quando->format('Y-m-d H:i:s'),
            'usuario' => $aluno->nome,
            'maquina' => 'Portaria Principal',
            'matricula' => $aluno->matricula,
            'movimento' => $movimento,
            'resultado' => ResultadoEnum::LIBERADO,
            'aluno_id' => $aluno->id,
        ]);
    }
}
