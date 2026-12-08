<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use App\Enums\MovimentoEnum;
use App\Enums\ResultadoEnum;
use App\Models\Estudante;

class AcessoLog extends Model
{
    use HasFactory;

    protected $table = 'acesso_logs';
    protected $fillable = [
        'incontrol_id',
        'data_hora',
        'usuario',
        'aluno_id',
        'maquina',
        'matricula',
        'movimento',
        'resultado',
    ];

    protected $casts = [
        'movimento' => MovimentoEnum::class,
        'resultado' => ResultadoEnum::class,
    ];

    public function estudante(){
        return $this->belongsTo(Estudante::class, 'aluno_id');
    }

    /**
     * Restringe as movimentações ao que o usuário pode ver:
     * administrador vê tudo; os demais veem só os próprios alunos
     * (mesma matrícula da conta ou alunos vinculados como responsável).
     */
    public function scopeVisivelPara(Builder $query, User $user): Builder
    {
        if ($user->is_admin) {
            return $query;
        }

        $estudantes = $user->estudantesAcompanhados();
        $matriculas = $estudantes->pluck('matricula')->push($user->matricula)->filter()->unique()->values()->all();
        $ids = $estudantes->pluck('id')->all();

        return $query->where(function (Builder $q) use ($matriculas, $ids) {
            $q->whereIn('matricula', $matriculas)->orWhereIn('aluno_id', $ids);
        });
    }

    /** Passagens de um aluno (pelo vínculo aluno_id ou pela matrícula gravada no evento). */
    public function scopeDoEstudante(Builder $query, Estudante $estudante): Builder
    {
        return $query->where(function (Builder $q) use ($estudante) {
            $q->where('aluno_id', $estudante->id)
                ->orWhere('matricula', $estudante->matricula);
        });
    }

    /** Somente entradas e saídas de acessos liberados (as passagens reais pela portaria). */
    public function scopePassagens(Builder $query): Builder
    {
        return $query
            ->where('resultado', ResultadoEnum::LIBERADO->value)
            ->whereIn('movimento', [MovimentoEnum::ENTRADA->value, MovimentoEnum::SAIDA->value]);
    }
}
