<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Listas e cartões (D37). O cartão não guarda quadro_id: o quadro vem pela
 * lista (D60).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('listas', function (Blueprint $table) {
            $table->id();
            $table->foreignId('quadro_id')->constrained('quadros')->cascadeOnDelete();
            $table->string('nome', 100);
            $table->unsignedInteger('posicao');
            $table->timestamp('arquivado_em')->nullable();
            $table->timestamp('excluido_em')->nullable();
            $table->timestamps();
            $table->index(['quadro_id', 'posicao']);
        });

        Schema::create('cartoes', function (Blueprint $table) {
            $table->id();
            $table->foreignId('lista_id')->constrained('listas')->cascadeOnDelete();
            $table->string('titulo', 255);
            $table->text('descricao')->nullable();
            $table->date('data_entrega')->nullable();
            $table->unsignedInteger('posicao');
            $table->foreignId('criado_por')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('arquivado_em')->nullable();
            $table->timestamp('excluido_em')->nullable();
            $table->timestamps();
            $table->index(['lista_id', 'posicao']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('cartoes');
        Schema::dropIfExists('listas');
    }
};
