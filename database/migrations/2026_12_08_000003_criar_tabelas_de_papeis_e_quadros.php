<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Papéis e permissões (D10, D20, D21, D26) e quadros com seus membros (D7).
 *
 * Os valores ficam escritos aqui, e não lidos do enum Permissao: uma
 * migration antiga não pode mudar de efeito quando o enum crescer.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('permissoes', function (Blueprint $table) {
            $table->id();
            $table->string('nome', 50)->unique();
            $table->timestamps();
        });

        Schema::create('papeis', function (Blueprint $table) {
            $table->id();
            $table->string('nome', 50)->unique();
            $table->timestamps();
        });

        Schema::create('papel_permissao', function (Blueprint $table) {
            $table->foreignId('papel_id')->constrained('papeis')->cascadeOnDelete();
            $table->foreignId('permissao_id')->constrained('permissoes')->cascadeOnDelete();
            $table->primary(['papel_id', 'permissao_id']);
        });

        Schema::create('quadros', function (Blueprint $table) {
            $table->id();
            $table->string('nome', 100);
            $table->foreignId('criado_por')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('arquivado_em')->nullable();
            $table->timestamp('excluido_em')->nullable();
            $table->timestamps();
        });

        Schema::create('quadro_membros', function (Blueprint $table) {
            $table->id();
            $table->foreignId('quadro_id')->constrained('quadros')->cascadeOnDelete();
            $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
            // Papel em uso não pode ser excluído sem reatribuir os membros (D22).
            $table->foreignId('papel_id')->constrained('papeis')->restrictOnDelete();
            $table->timestamps();
            $table->unique(['quadro_id', 'user_id']);
            $table->index('user_id');
        });

        $this->gravarPapeisPadrao();
    }

    public function down(): void
    {
        Schema::dropIfExists('quadro_membros');
        Schema::dropIfExists('quadros');
        Schema::dropIfExists('papel_permissao');
        Schema::dropIfExists('papeis');
        Schema::dropIfExists('permissoes');
    }

    /**
     * Os quatro papéis padrão e suas permissões (tabela da D10).
     */
    private function gravarPapeisPadrao(): void
    {
        $agora = now();

        $permissoes = [
            'comentar', 'editar_cartoes', 'atribuir_responsaveis', 'gerenciar_listas',
            'gerenciar_etiquetas', 'arquivar', 'excluir', 'gerenciar_membros', 'gerenciar_quadro',
        ];

        $papeis = [
            'Gerente' => $permissoes,
            'Supervisor' => ['comentar', 'editar_cartoes', 'atribuir_responsaveis', 'gerenciar_listas', 'gerenciar_etiquetas', 'arquivar'],
            'Usuário' => ['comentar', 'editar_cartoes'],
            'Leitor' => [],
        ];

        foreach ($permissoes as $nome) {
            DB::table('permissoes')->insert(['nome' => $nome, 'created_at' => $agora, 'updated_at' => $agora]);
        }

        $idsDasPermissoes = DB::table('permissoes')->pluck('id', 'nome');

        foreach ($papeis as $papel => $doPapel) {
            $papelId = DB::table('papeis')->insertGetId(['nome' => $papel, 'created_at' => $agora, 'updated_at' => $agora]);

            foreach ($doPapel as $permissao) {
                DB::table('papel_permissao')->insert(['papel_id' => $papelId, 'permissao_id' => $idsDasPermissoes[$permissao]]);
            }
        }
    }
};
