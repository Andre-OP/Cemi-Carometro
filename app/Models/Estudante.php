<?php

namespace App\Models;

use App\Support\CodigoVinculo;
use Illuminate\Database\Eloquent\Model;
use App\Models\User;
use App\Models\AcessoLog;

class Estudante extends Model
{
    protected $table = 'estudantes';
    protected $fillable = ['nome','matricula','serie','turma','ativo','estudante_id',];

    // O código de vínculo só é exibido para o administrador (acessado explicitamente).
    protected $hidden = ['codigo_vinculo'];

    protected static function booted(): void
    {
        // Todo estudante novo (cadastro, CSV ou criado pelo sync) já nasce com um código.
        static::creating(function (Estudante $estudante) {
            if (blank($estudante->codigo_vinculo)) {
                $estudante->codigo_vinculo = static::gerarCodigoUnico();
            }
        });
    }

    public function responsaveis(){
        return $this->belongsToMany(User::class, 'estudante_responsavel' ,'estudante_id','user_id');
    }

    public function acessoLogs(){
        return $this->hasMany(AcessoLog::class, 'aluno_id');
    }

    /** "1ª série · Turma A" (ou null quando não há série nem turma). */
    public function descricaoTurma(): ?string
    {
        $partes = array_filter([
            $this->serie ? "{$this->serie}ª série" : null,
            $this->turma ? "Turma {$this->turma}" : null,
        ]);

        return $partes ? implode(' · ', $partes) : null;
    }

    /**
     * Contas que devem receber o e-mail de entrada/saída deste aluno: responsáveis
     * vinculados pelo código e contas antigas de responsável que usam a matrícula do aluno.
     * A conta do próprio aluno (criada pela secretaria, com e-mail interno) fica de fora.
     *
     * @return \Illuminate\Database\Eloquent\Collection<int, User>
     */
    public function responsaveisParaAviso()
    {
        return User::query()
            ->where('notificar_email', true)
            ->where('is_admin', false)
            ->whereNotNull('email')
            ->where(function ($query) {
                $query->whereHas('estudantes', fn ($alunos) => $alunos->where('estudantes.id', $this->id))
                    ->orWhere(fn ($antigas) => $antigas
                        ->where('matricula', $this->matricula)
                        ->whereNull('estudante_id'));
            })
            ->get();
    }

    /**
     * Estudante ATIVO com esta matrícula cujo código de vínculo confere (ou null).
     * Aceita o código em qualquer formato digitado ("k7qm-4xnb", "K7QM 4XNB"...).
     */
    public static function codigoValido(string $matricula, string $codigo): ?self
    {
        $codigo = CodigoVinculo::normalizar($codigo);
        if ($codigo === '') {
            return null;
        }

        $estudante = static::where('matricula', trim($matricula))->where('ativo', true)->first();

        return $estudante && hash_equals((string) $estudante->codigo_vinculo, $codigo) ? $estudante : null;
    }

    /** Gera e grava um novo código (o anterior deixa de valer). */
    public function renovarCodigoVinculo(): string
    {
        $this->codigo_vinculo = static::gerarCodigoUnico();
        $this->save();

        return $this->codigo_vinculo;
    }

    private static function gerarCodigoUnico(): string
    {
        return CodigoVinculo::gerarUnico(
            fn (string $codigo) => static::where('codigo_vinculo', $codigo)->exists()
        );
    }

    protected $casts = [
    'ativo' => 'boolean',
    'created_at' => 'datetime',
    'updated_at' => 'datetime',
];
}
