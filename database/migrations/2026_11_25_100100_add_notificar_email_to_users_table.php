<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            // Cada responsável escolhe se quer receber e-mail a cada entrada/saída
            // (o envio só acontece se a escola ativar ESCOLA_NOTIFICAR_EMAIL).
            $table->boolean('notificar_email')->default(true);
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn('notificar_email');
        });
    }
};
