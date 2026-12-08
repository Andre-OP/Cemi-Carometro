<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\PendingRequest;
use Illuminate\Support\Facades\Http;
use App\Models\AcessoLog;
use Carbon\Carbon;
use App\Enums\MovimentoEnum;
use App\Enums\ResultadoEnum;
use App\Models\Estudante;
use App\Notifications\MovimentacaoRegistrada;

class SyncAcessosInControl extends Command
{
    protected $signature = 'incontrol:sync';
    protected $description = 'Faz login e sincroniza as entradas e saídas do InControl Web';

    public function handle()
    {
        // Endereço e credenciais vêm de config/services.php (.env). Os valores
        // padrão são os mesmos que antes ficavam fixos neste arquivo.
        $config = config('services.incontrol');
        $baseUrl = rtrim($config['url'], '/');
        $limite = max(1, (int) $config['limit']);

        $this->info('1. Iniciando processo de Login no InControl...');

        $curlOptions = $this->opcoesDeConexao($baseUrl);
        if ($curlOptions === null) {
            return self::FAILURE;
        }

        // ETAPA 1: FAZER LOGIN PARA PEGAR O TOKEN (Usando a rota /v1/auth/)
        try {
            $loginResponse = $this->cliente($curlOptions)
                ->withHeaders([
                    'Content-Type' => 'application/json',
                    'Accept' => 'application/json',
                ])
                ->post("{$baseUrl}/v1/auth/", [
                    'username' => $config['username'],
                    'password' => $config['password'],
                ]);
        } catch (ConnectionException $e) {
            $this->error("Não foi possível conectar ao InControl em {$baseUrl}: " . $e->getMessage());
            return self::FAILURE;
        }

        if (!$loginResponse->successful()) {
            $this->error('Falha ao fazer login. Status: ' . $loginResponse->status());
            return self::FAILURE;
        }

        // O InControl retorna o token dentro do JSON
        $tokenData = $loginResponse->json();

        // Em muitas APIs JWT a chave se chama 'token'.
        $token = $tokenData['token'] ?? null;

        if (!$token) {
            $this->error('Login bem-sucedido, mas a resposta não contém o token esperado.');
            return self::FAILURE;
        }

        $this->info('Login realizado com sucesso! Token fresquinho obtido.');
        $this->info('2. Buscando eventos de acesso...');

        // ETAPA 2: BUSCAR OS EVENTOS USANDO O NOVO TOKEN
        $authHeader = str_starts_with($token, 'JWT ') ? $token : 'JWT ' . $token;

        try {
            $eventosResponse = $this->cliente($curlOptions)
                ->withHeaders([
                    'Accept' => 'application/json',
                    'Authorization' => $authHeader,
                ])
                ->get("{$baseUrl}/v1/evento", [
                    'page' => 1,
                    'limit' => $limite,
                ]);
        } catch (ConnectionException $e) {
            $this->error("Conexão com o InControl perdida ao buscar eventos: " . $e->getMessage());
            return self::FAILURE;
        }

        if ($eventosResponse->successful()) {
            $eventosJson = collect($eventosResponse->json('data'))
                ->sortBy('data_evento')
                ->values();
            $this->info("SUCESSO TOTAL! {$eventosJson->count()} evento(s) recebidos da API.");

            if ($eventosJson->count() >= $limite) {
                $this->warn("Foram recebidos {$limite} eventos (o limite). Pode haver eventos mais antigos ainda não importados: aumente INCONTROL_LIMIT no .env.");
            }

            foreach ($eventosJson as $evento) {
                $dataHora = Carbon::createFromTimeStampMs($evento['data_evento'])->timezone('America/Sao_Paulo');
                $nomeAluno = $evento['pessoa_nome'] ?? null;
                $matricula = $evento['matricula'] ?? null;

                $resultado = match ((int) ($evento['status'] ?? -1)) {
                    1 => ResultadoEnum::LIBERADO,
                    0 => ResultadoEnum::NEGADO,
                    2 => ResultadoEnum::ALARME,
                    default => ResultadoEnum::DESCONHECIDO,
                };

                // Só um acesso LIBERADO é uma passagem de verdade pela portaria: é ele que
                // alterna entrada/saída. Acesso negado ou alarme não mudam a situação do aluno
                // (ficam como "Desconhecido" e aparecem apenas no histórico da secretaria).
                if ($resultado === ResultadoEnum::LIBERADO) {
                    // Último acesso liberado do aluno hoje, ANTES deste evento. A matrícula só
                    // entra na busca quando existe: eventos sem matrícula não podem ser ligados
                    // a registros de outras pessoas também sem matrícula.
                    $anterior = AcessoLog::where(function ($query) use ($nomeAluno, $matricula) {
                            $query->where('usuario', $nomeAluno);
                            if (filled($matricula)) {
                                $query->orWhere('matricula', $matricula);
                            }
                        })
                        ->where('resultado', ResultadoEnum::LIBERADO->value)
                        ->whereIn('movimento', [MovimentoEnum::ENTRADA->value, MovimentoEnum::SAIDA->value])
                        ->whereDate('data_hora', $dataHora)
                        ->where('data_hora', '<', $dataHora)
                        ->latest('data_hora')
                        ->first();

                    $movimento = $anterior?->movimento === MovimentoEnum::ENTRADA
                        ? MovimentoEnum::SAIDA
                        : MovimentoEnum::ENTRADA;
                } else {
                    $movimento = MovimentoEnum::DESCONHECIDO;
                }

                $estudante = filled($matricula)
                    ? Estudante::where('matricula', $matricula)->first()
                    : null;

                if (!$estudante && filled($matricula)) {
                    $this->warn("Aluno com matrícula {$matricula} não encontrado no banco. Criando novo registro...");
                    $estudante = Estudante::create([
                        'nome' => $nomeAluno ?: 'Desconhecido',
                        'matricula' => $matricula,
                        'ativo' => true,
                    ]);
                }
                $log = AcessoLog::updateOrCreate(
                    ['incontrol_id' => $evento['id']],
                    [
                        'data_hora' => $dataHora,
                        'matricula' => $matricula,
                        'usuario' => $nomeAluno ?: 'Desconhecido',
                        'maquina' => ($evento['ponto_acesso_nome'] ?? null) ?: 'Desconhecido',
                        'movimento' => $movimento,
                        'resultado' => $resultado,
                        'aluno_id' => $estudante ? $estudante->id : null,
                    ]
                );

                // Aviso aos responsáveis: só para passagens novas e recentes. Assim, a primeira
                // importação (que traz o histórico) não dispara uma enxurrada de e-mails.
                if ($log->wasRecentlyCreated && $estudante && $resultado === ResultadoEnum::LIBERADO) {
                    $this->avisarResponsaveis($estudante, $log, $dataHora);
                }
            }
            $this->info('Sincronização concluída com sucesso! Todos os registros estão no banco.');
        } else {
            $this->error('Falhou ao buscar eventos. Status code: ' . $eventosResponse->status());
            return self::FAILURE;
        }

        return self::SUCCESS;
    }

    /**
     * Envia o e-mail de entrada/saída aos responsáveis do aluno (se a escola ativou
     * ESCOLA_NOTIFICAR_EMAIL). Uma falha de e-mail nunca interrompe a sincronização.
     */
    private function avisarResponsaveis(Estudante $estudante, AcessoLog $log, Carbon $dataHora): void
    {
        if (! config('escola.notificar_email')) {
            return;
        }

        $janela = max(1, (int) config('escola.notificar_ate_minutos', 30));
        if ($dataHora->lt(now()->subMinutes($janela))) {
            return;
        }

        try {
            $aviso = new MovimentacaoRegistrada(
                $estudante->nome,
                $log->movimento->value,
                $dataHora->format('Y-m-d H:i:s'),
                $log->maquina,
            );

            foreach ($estudante->responsaveisParaAviso() as $responsavel) {
                $responsavel->notify($aviso);
            }
        } catch (\Throwable $e) {
            report($e);
            $this->warn("Não foi possível enviar o aviso de {$estudante->nome}: {$e->getMessage()}");
        }
    }

    /**
     * Monta o cliente HTTP do InControl (certificado autoassinado, com timeout
     * para uma conexão travada não prender o agendador por horas).
     */
    private function cliente(array $curlOptions): PendingRequest
    {
        $http = Http::withOptions($curlOptions)
            ->connectTimeout(10)
            ->timeout(30);

        return config('services.incontrol.verify_ssl') ? $http : $http->withoutVerifying();
    }

    /**
     * O container Docker não enxerga o IP do Windows sozinho (fica numa
     * rede isolada do WSL2). Por isso o IP é calculado no WSL (onde ele
     * é visível via "ip route show default") e injetado no container
     * pela variável de ambiente WSL_HOST_IP, definida no compose.yaml.
     *
     * Fora do Sail (instalação local ou servidor), a variável não é necessária
     * e a conexão é feita direto na URL configurada.
     *
     * @return array<string, mixed>|null  opções do Guzzle, ou null se a configuração estiver inválida
     */
    private function opcoesDeConexao(string $baseUrl): ?array
    {
        $gateway = getenv('WSL_HOST_IP');

        if ($gateway === false || $gateway === '') {
            if (getenv('LARAVEL_SAIL')) {
                $this->error('Variável WSL_HOST_IP não definida ou inválida. Confirme que ela está exportada no ~/.bashrc do WSL, mapeada no docker-compose.yml, e que o container foi recriado (sail down && sail up -d).');
                return null;
            }

            $this->info("WSL_HOST_IP não definida: conectando diretamente em {$baseUrl}");
            return [];
        }

        if (!filter_var($gateway, FILTER_VALIDATE_IP)) {
            $this->error('Variável WSL_HOST_IP não definida ou inválida. Confirme que ela está exportada no ~/.bashrc do WSL, mapeada no docker-compose.yml, e que o container foi recriado (sail down && sail up -d).');
            return null;
        }

        $this->info("Gateway detectado: {$gateway}");

        // Mantemos o host original na URL (caso o InControl valide o header Host),
        // mas apontamos a conexão TCP para o gateway descoberto acima.
        $partes = parse_url($baseUrl);
        $host = $partes['host'] ?? 'localhost';
        $porta = $partes['port'] ?? (($partes['scheme'] ?? 'https') === 'http' ? 80 : 443);

        return [
            'curl' => [
                CURLOPT_RESOLVE => ["{$host}:{$porta}:{$gateway}"],
            ],
        ];
    }
}
