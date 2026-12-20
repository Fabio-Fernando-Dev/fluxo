<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Convites e links de redefinição de senha (D14, D25, D36, D64, D65).
 * Guarda só o hash do token (D51).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('links_acesso', function (Blueprint $table) {
            $table->id();
            $table->string('tipo', 30);
            $table->string('token_hash', 64)->unique();

            // Só na redefinição de senha: a conta cuja senha será trocada.
            $table->foreignId('user_id')->nullable()->constrained('users')->cascadeOnDelete();

            $table->foreignId('criado_por')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('expira_em');
            $table->timestamp('usado_em')->nullable();
            $table->timestamp('revogado_em')->nullable();
            $table->timestamps();

            $table->index(['tipo', 'usado_em', 'revogado_em']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('links_acesso');
    }
};
