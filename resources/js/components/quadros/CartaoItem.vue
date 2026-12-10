<script setup lang="ts">
import { Form } from '@inertiajs/vue3';
import { Pencil, Trash2 } from '@lucide/vue';
import { ref } from 'vue';
import ConfirmarAcao from '@/components/ConfirmarAcao.vue';
import InputError from '@/components/InputError.vue';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { destroy, update } from '@/routes/quadros/cartoes';
import type { PodeNoQuadro, ResumoDoCartao } from '@/types/quadros';

const props = defineProps<{
    quadroId: number;
    cartao: ResumoDoCartao;
    pode: PodeNoQuadro;
}>();

const editando = ref(false);
</script>

<template>
    <li
        class="group relative rounded-lg border bg-card px-3 py-2 text-sm shadow-xs"
        :class="{ editando, 'cursor-grab': pode.editarCartoes && !editando }"
        :data-test="`cartao-${cartao.id}`"
    >
        <Form
            v-if="editando"
            v-bind="update.form({ quadro: props.quadroId, cartao: cartao.id })"
            :options="{ preserveScroll: true }"
            class="space-y-1"
            @success="editando = false"
            v-slot="{ errors, processing }"
        >
            <Input
                name="titulo"
                :default-value="cartao.titulo"
                required
                maxlength="255"
                v-focus
                :disabled="processing"
                :aria-label="$t('Título do cartão')"
                @keydown.esc="editando = false"
            />
            <InputError :message="errors.titulo" />
        </Form>

        <template v-else>
            <p class="pr-12 break-words whitespace-pre-wrap">
                {{ cartao.titulo }}
            </p>
            <div
                class="absolute top-1 right-1 flex opacity-0 transition-opacity group-focus-within:opacity-100 group-hover:opacity-100"
            >
                <Button
                    v-if="pode.editarCartoes"
                    size="icon"
                    variant="ghost"
                    class="size-7"
                    :aria-label="$t('Editar título')"
                    @click="editando = true"
                >
                    <Pencil class="size-3.5" />
                </Button>
                <ConfirmarAcao
                    v-if="pode.excluir"
                    :rotulo="$t('Excluir')"
                    :titulo="$t('Excluir este cartão?')"
                    :descricao="
                        $t(
                            'O cartão vai para a lixeira do quadro, de onde pode ser restaurado.',
                        )
                    "
                    :confirmar="$t('Excluir cartão')"
                    :acao="
                        destroy.form({
                            quadro: props.quadroId,
                            cartao: cartao.id,
                        })
                    "
                    destrutiva
                >
                    <template #gatilho>
                        <Button
                            size="icon"
                            variant="ghost"
                            class="size-7"
                            :aria-label="$t('Excluir cartão')"
                        >
                            <Trash2 class="size-3.5" />
                        </Button>
                    </template>
                </ConfirmarAcao>
            </div>
        </template>
    </li>
</template>
