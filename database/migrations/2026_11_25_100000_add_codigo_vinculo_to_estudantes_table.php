<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Código de vínculo: a secretaria entrega à família, que o usa (com a matrícula do aluno)
 * para criar a conta de responsável. Evita que qualquer pessoa que saiba uma matrícula
 * consiga ver as entradas e saídas de um aluno.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('estudantes', function (Blueprint $table) {
            $table->string('codigo_vinculo', 16)->nullable()->unique();
        });

        // Estudantes já cadastrados também recebem um código.
        $usados = [];
        foreach (DB::table('estudantes')->whereNull('codigo_vinculo')->pluck('id') as $id) {
            do {
                $codigo = $this->gerarCodigo();
            } while (isset($usados[$codigo]));

            $usados[$codigo] = true;
            DB::table('estudantes')->where('id', $id)->update(['codigo_vinculo' => $codigo]);
        }
    }

    public function down(): void
    {
        Schema::table('estudantes', function (Blueprint $table) {
            $table->dropUnique(['codigo_vinculo']);
            $table->dropColumn('codigo_vinculo');
        });
    }

    /** 8 caracteres sem 0/O/1/I (mesmo alfabeto de App\Support\CodigoVinculo). */
    private function gerarCodigo(): string
    {
        $alfabeto = 'ABCDEFGHJKLMNPQRSTUVWXYZ23456789';
        $codigo = '';
        for ($i = 0; $i < 8; $i++) {
            $codigo .= $alfabeto[random_int(0, strlen($alfabeto) - 1)];
        }

        return $codigo;
    }
};
