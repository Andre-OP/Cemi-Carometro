<?php

namespace App\Models;

// use Illuminate\Contracts\Auth\MustVerifyEmail;
use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use App\Models\Estudante;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Notifications\Notifiable;

#[Fillable(['name', 'matricula', 'password', 'is_admin','email','estudante_id', 'notificar_email'])]
#[Hidden(['password', 'remember_token'])]
class User extends Authenticatable
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, Notifiable;

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
            'is_admin' => 'boolean',
            'notificar_email' => 'boolean',
        ];
    }
    /**
     * Identificador interno ("RESP-K7QM4XNB") para a coluna matricula das contas de
     * responsável, que entram com o e-mail e não têm matrícula escolar própria.
     */
    public static function matriculaInterna(): string
    {
        return 'RESP-'.\App\Support\CodigoVinculo::gerarUnico(
            fn (string $codigo) => static::where('matricula', 'RESP-'.$codigo)->exists()
        );
    }

    public function estudantes()
    {
        return $this->belongsToMany(Estudante::class, 'estudante_responsavel', 'user_id', 'estudante_id');
    }

    /**
     * Estudantes cujas movimentações este usuário pode acompanhar: os vinculados na
     * tabela estudante_responsavel (responsáveis, via código de vínculo), o aluno ligado
     * por estudante_id (conta criada pela secretaria) e o aluno com a mesma matrícula da
     * conta (contas antigas, em que o responsável se cadastrava com a matrícula do filho).
     *
     * @return Collection<int, Estudante>
     */
    public function estudantesAcompanhados(): Collection
    {
        return Estudante::query()
            ->where(function ($query) {
                $query->where('matricula', $this->matricula)
                    ->orWhereHas('responsaveis', fn ($responsaveis) => $responsaveis->where('users.id', $this->id));

                if ($this->estudante_id) {
                    $query->orWhere('estudantes.id', $this->estudante_id);
                }
            })
            ->orderBy('nome')
            ->get();
    }
}
