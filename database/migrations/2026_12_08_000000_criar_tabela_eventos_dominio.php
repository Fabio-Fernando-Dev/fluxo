<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Eventos de domínio (D71): um registro por mudança feita por uma ação.
 * A tabela só recebe inserções.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('eventos_dominio', function (Blueprint $table) {
            $table->id();
            $table->string('tipo');

            // Sem chave estrangeira: o histórico fica para sempre (D56), mesmo
            // depois que o quadro é apagado de vez pela lixeira (D39).
            $table->unsignedBigInteger('quadro_id')->nullable();

            // Vazio em ações do sistema (tarefas do agendador).
            $table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();

            $table->string('alvo_tipo')->nullable();
            $table->unsignedBigInteger('alvo_id')->nullable();
            $table->json('antes')->nullable();
            $table->json('depois')->nullable();
            $table->timestamp('created_at')->useCurrent();

            $table->index(['quadro_id', 'created_at']);
            $table->index(['alvo_tipo', 'alvo_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('eventos_dominio');
    }
};
