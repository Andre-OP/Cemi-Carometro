<?php

namespace Tests\Concerns;

use App\Enums\MovimentoEnum;
use App\Enums\ResultadoEnum;
use App\Models\AcessoLog;
use App\Models\Estudante;
use App\Models\User;

/**
 * Atalhos para montar alunos, contas e passagens pela portaria nos testes.
 */
trait CriaDadosDaEscola
{
    private int $proximoEvento = 0;

    protected function criarEstudante(string $nome, string $matricula, array $extra = []): Estudante
    {
        return Estudante::create(array_merge([
            'nome' => $nome,
            'matricula' => $matricula,
            'serie' => '1',
            'turma' => 'A',
            'ativo' => true,
        ], $extra));
    }

    protected function criarAdmin(): User
    {
        return User::create([
            'name' => 'Administrador',
            'matricula' => 'ADM-1',
            'email' => 'admin@escola.test',
            'password' => 'password',
            'is_admin' => true,
        ]);
    }

    /** Responsável vinculado pelo código (matrícula interna, como no cadastro real). */
    protected function criarResponsavel(string $email = 'mae@exemplo.com', ?Estudante $aluno = null): User
    {
        $responsavel = User::create([
            'name' => 'Responsável '.$email,
            'matricula' => User::matriculaInterna(),
            'email' => $email,
            'password' => 'password',
            'is_admin' => false,
        ]);

        if ($aluno) {
            $responsavel->estudantes()->attach($aluno->id);
        }

        return $responsavel;
    }

    protected function passagem(
        Estudante $aluno,
        string $quando,
        MovimentoEnum $movimento,
        ResultadoEnum $resultado = ResultadoEnum::LIBERADO,
    ): AcessoLog {
        return AcessoLog::create([
            'incontrol_id' => ++$this->proximoEvento,
            'data_hora' => $quando,
            'usuario' => $aluno->nome,
            'matricula' => $aluno->matricula,
            'maquina' => 'Portaria',
            'movimento' => $movimento,
            'resultado' => $resultado,
            'aluno_id' => $aluno->id,
        ]);
    }

    protected function entrada(Estudante $aluno, string $quando): AcessoLog
    {
        return $this->passagem($aluno, $quando, MovimentoEnum::ENTRADA);
    }

    protected function saida(Estudante $aluno, string $quando): AcessoLog
    {
        return $this->passagem($aluno, $quando, MovimentoEnum::SAIDA);
    }
}
