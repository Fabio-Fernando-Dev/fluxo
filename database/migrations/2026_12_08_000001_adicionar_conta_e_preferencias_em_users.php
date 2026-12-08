<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Situação da conta e preferências do usuário (D13, D35, D64, D12, D75).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->boolean('eh_admin')->default(false);

            // Vazio = conta pendente, aguardando aprovação (D64).
            $table->timestamp('aprovado_em')->nullable();

            // Preenchido = conta desativada (D35).
            $table->timestamp('desativado_em')->nullable();

            // Vazios = automático, pelo navegador (D12, D75).
            $table->string('idioma', 10)->nullable();
            $table->string('fuso_horario', 64)->nullable();
        });

        // No máximo um Administrador (D13), garantido pelo próprio banco.
        DB::statement('CREATE UNIQUE INDEX users_um_unico_admin ON users (eh_admin) WHERE eh_admin = 1');
    }

    public function down(): void
    {
        DB::statement('DROP INDEX IF EXISTS users_um_unico_admin');

        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn(['eh_admin', 'aprovado_em', 'desativado_em', 'idioma', 'fuso_horario']);
        });
    }
};
