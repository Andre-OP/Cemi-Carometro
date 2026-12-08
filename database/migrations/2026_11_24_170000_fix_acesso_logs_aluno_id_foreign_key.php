<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Corrige bancos criados com a versão antiga da migration
 * 2026_09_05_153638_add_aluno_id_to_acesso_los, em que acesso_logs.aluno_id
 * tinha chave estrangeira para "users" (com cascade), embora o sync grave o id
 * do estudante. Em bancos novos a migration original já cria a FK correta e
 * esta migration não faz nada.
 */
return new class extends Migration
{
    public function up(): void
    {
        $apontaParaUsers = collect(Schema::getForeignKeys('acesso_logs'))
            ->contains(fn (array $fk) => $fk['columns'] === ['aluno_id'] && $fk['foreign_table'] === 'users');

        if (! $apontaParaUsers) {
            return;
        }

        // Os valores atuais são ids de estudantes (ou de usuários, por coincidência) e
        // não são confiáveis: zera, troca a FK e recalcula pela matrícula.
        DB::table('acesso_logs')->update(['aluno_id' => null]);

        Schema::table('acesso_logs', function (Blueprint $table) {
            $table->dropForeign(['aluno_id']);
        });

        DB::statement(
            'UPDATE acesso_logs SET aluno_id = ('
            .'SELECT estudantes.id FROM estudantes WHERE estudantes.matricula = acesso_logs.matricula'
            .') WHERE matricula IS NOT NULL'
        );

        Schema::table('acesso_logs', function (Blueprint $table) {
            $table->foreign('aluno_id')->references('id')->on('estudantes')->nullOnDelete();
        });
    }

    public function down(): void
    {
        // Não restaura a FK antiga: ela estava errada (apontava para "users").
    }
};
