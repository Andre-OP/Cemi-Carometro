<?php

namespace App\Notifications;

use Carbon\Carbon;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

/**
 * E-mail enviado ao responsável quando o aluno entra ou sai da escola.
 * Recebe só texto (nada de models) para ser serializado com segurança na fila.
 */
class MovimentacaoRegistrada extends Notification implements ShouldQueue
{
    use Queueable;

    /**
     * @param  string  $movimento  "Entrada" ou "Saída"
     * @param  string  $dataHora  "Y-m-d H:i:s" no horário de Brasília
     */
    public function __construct(
        public string $aluno,
        public string $movimento,
        public string $dataHora,
        public ?string $portaria = null,
    ) {
    }

    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        $quando = Carbon::parse($this->dataHora);
        $entrou = $this->movimento === 'Entrada';
        $acao = $entrou ? 'entrou na escola' : 'saiu da escola';

        $mensagem = (new MailMessage)
            ->subject("{$this->aluno} {$acao} às {$quando->format('H:i')}")
            ->greeting('Olá, '.($notifiable->name ?? 'responsável').'!')
            ->line("{$this->aluno} {$acao} em {$quando->format('d/m/Y')}, às {$quando->format('H:i')}.");

        if ($this->portaria) {
            $mensagem->line("Registro na portaria: {$this->portaria}.");
        }

        return $mensagem
            ->action('Ver movimentações', url('/'))
            ->line('Para parar de receber estes avisos, desmarque a opção em "Meus alunos".')
            ->salutation(config('escola.nome', 'CEMI Cruzeiro'));
    }
}
