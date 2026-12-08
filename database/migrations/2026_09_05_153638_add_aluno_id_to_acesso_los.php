<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('acesso_logs', function (Blueprint $table) {
            // aluno_id guarda o id do ESTUDANTE (é o que o incontrol:sync grava e o que
            // AcessoLog::estudante() usa). Antes apontava para "users" por engano; bancos
            // que já rodaram essa versão são corrigidos pela migration
            // 2026_11_24_170000_fix_acesso_logs_aluno_id_foreign_key.
            $table->foreignId('aluno_id')->nullable()->constrained('estudantes')->nullOnDelete();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('acesso_logs', function (Blueprint $table) {
            //
        });
    }
};
