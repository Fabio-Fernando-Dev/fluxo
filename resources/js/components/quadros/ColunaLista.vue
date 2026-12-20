<script setup lang="ts">
import { Form, router } from '@inertiajs/vue3';
import { Ellipsis, Plus, X } from '@lucide/vue';
import { nextTick, ref } from 'vue';
import Draggable from 'vuedraggable';
import CartaoItem from '@/components/quadros/CartaoItem.vue';
import InputError from '@/components/InputError.vue';
import { Button } from '@/components/ui/button';
import {
    Dialog,
    DialogClose,
    DialogContent,
    DialogDescription,
    DialogFooter,
    DialogTitle,
} from '@/components/ui/dialog';
import {
    DropdownMenu,
    DropdownMenuContent,
    DropdownMenuItem,
    DropdownMenuTrigger,
} from '@/components/ui/dropdown-menu';
import { Input } from '@/components/ui/input';
import {
    store as criarCartao,
    mover as moverCartao,
} from '@/routes/quadros/cartoes';
import { destroy, update } from '@/routes/quadros/listas';
import type {
    ListaDoQuadro,
    PodeNoQuadro,
    ResumoDoCartao,
} from '@/types/quadros';

const props = defineProps<{
    quadroId: number;
    lista: ListaDoQuadro;
    pode: PodeNoQuadro;
}>();

const renomeando = ref(false);
const adicionandoCartao = ref(false);
// Recria o campo depois de cada cartão criado: limpa o texto e mantém o foco.
const cartoesCriados = ref(0);
const confirmandoExclusao = ref(false);
const campoNome = ref<InstanceType<typeof Input> | null>(null);

type MudancaDeCartao = {
    added?: { element: ResumoDoCartao; newIndex: number };
    moved?: { element: ResumoDoCartao; newIndex: number };
};

// Cartão solto nesta lista (vindo dela mesma ou de outra): só a intenção vai
// ao servidor (D4), "nesta lista, logo depois do cartão A", ou o início.
const aoMoverCartao = (evento: MudancaDeCartao): void => {
    const movimento = evento.added ?? evento.moved;

    if (!movimento) {
        return;
    }

    const anterior = props.lista.cartoes[movimento.newIndex - 1];

    router.patch(
        moverCartao.url({
            quadro: props.quadroId,
            cartao: movimento.element.id,
        }),
        { lista_id: props.lista.id, depois_de: anterior?.id ?? null },
        { preserveScroll: true, preserveState: true },
    );
};

// O menu prende o foco enquanto está aberto e o devolve ao botão ao fechar.
// Ao renomear, o foco vai para o campo do nome depois que o menu fecha.
const aoFecharMenu = (event: Event): void => {
    if (!renomeando.value) {
        return;
    }

    event.preventDefault();
    void nextTick(() =>
        (campoNome.value?.$el as HTMLElement | undefined)?.focus(),
    );
};
</script>

<template>
    <section
        class="flex max-h-full w-72 shrink-0 flex-col rounded-xl bg-muted/60"
        :data-test="`lista-${lista.id}`"
    >
        <header class="flex items-start gap-1 p-2 pb-1">
            <Form
                v-if="renomeando"
                v-bind="
                    update.form({ quadro: props.quadroId, lista: lista.id })
                "
                :options="{ preserveScroll: true }"
                class="flex-1 space-y-1"
                @success="renomeando = false"
                v-slot="{ errors, processing }"
            >
                <Input
                    ref="campoNome"
                    name="nome"
                    :default-value="lista.nome"
                    required
                    maxlength="100"
                    :disabled="processing"
                    :aria-label="$t('Nome da lista')"
                    @keydown.esc="renomeando = false"
                />
                <InputError :message="errors.nome" />
            </Form>
            <h2
                v-else
                class="alca-lista flex-1 px-2 py-1.5 text-sm font-semibold break-words"
                :class="{ 'cursor-grab': pode.gerenciarListas }"
            >
                {{ lista.nome }}
            </h2>

            <DropdownMenu v-if="pode.gerenciarListas || pode.excluir">
                <DropdownMenuTrigger as-child>
                    <Button
                        size="icon"
                        variant="ghost"
                        class="size-8"
                        :aria-label="$t('Ações da lista')"
                    >
                        <Ellipsis />
                    </Button>
                </DropdownMenuTrigger>
                <DropdownMenuContent
                    align="end"
                    @close-auto-focus="aoFecharMenu"
                >
                    <DropdownMenuItem
                        v-if="pode.gerenciarListas"
                        @select="renomeando = true"
                    >
                        {{ $t('Renomear lista') }}
                    </DropdownMenuItem>
                    <DropdownMenuItem
                        v-if="pode.excluir"
                        variant="destructive"
                        @select="confirmandoExclusao = true"
                    >
                        {{ $t('Excluir lista') }}
                    </DropdownMenuItem>
                </DropdownMenuContent>
            </DropdownMenu>
        </header>

        <!-- A área recebe cartões mesmo vazia (min-h). Campos e botões não
             iniciam o arrastar, e um cartão em edição não é arrastado. -->
        <Draggable
            :list="lista.cartoes"
            item-key="id"
            group="cartoes"
            tag="ul"
            ghost-class="opacity-40"
            filter="input, textarea, button, .editando"
            :prevent-on-filter="false"
            :disabled="!pode.editarCartoes"
            :delay="200"
            :delay-on-touch-only="true"
            class="min-h-2 flex-1 space-y-2 overflow-y-auto px-2 pb-1"
            :data-test="`cartoes-${lista.id}`"
            @change="aoMoverCartao"
        >
            <template #item="{ element }">
                <CartaoItem
                    :quadro-id="quadroId"
                    :cartao="element"
                    :pode="pode"
                />
            </template>
        </Draggable>

        <footer v-if="pode.editarCartoes" class="p-2 pt-1">
            <Form
                v-if="adicionandoCartao"
                v-bind="
                    criarCartao.form({
                        quadro: props.quadroId,
                        lista: lista.id,
                    })
                "
                :options="{ preserveScroll: true }"
                @success="cartoesCriados++"
                class="space-y-2"
                v-slot="{ errors, processing }"
            >
                <Input
                    :key="cartoesCriados"
                    name="titulo"
                    required
                    maxlength="255"
                    v-focus
                    :placeholder="$t('Título do cartão')"
                    @keydown.esc="adicionandoCartao = false"
                />
                <InputError :message="errors.titulo" />
                <div class="flex items-center gap-1">
                    <Button type="submit" size="sm" :disabled="processing">
                        {{ $t('Adicionar cartão') }}
                    </Button>
                    <Button
                        type="button"
                        size="icon"
                        variant="ghost"
                        class="size-8"
                        :aria-label="$t('Cancelar')"
                        @click="adicionandoCartao = false"
                    >
                        <X />
                    </Button>
                </div>
            </Form>
            <Button
                v-else
                variant="ghost"
                class="w-full justify-start text-muted-foreground"
                :data-test="`adicionar-cartao-${lista.id}`"
                @click="adicionandoCartao = true"
            >
                <Plus />
                {{ $t('Adicionar cartão') }}
            </Button>
        </footer>

        <Dialog v-model:open="confirmandoExclusao">
            <DialogContent>
                <DialogTitle>
                    {{ $t('Excluir a lista ":nome"?', { nome: lista.nome }) }}
                </DialogTitle>
                <DialogDescription>
                    {{
                        $t(
                            'A lista e os cartões dela vão para a lixeira do quadro, de onde podem ser restaurados juntos.',
                        )
                    }}
                </DialogDescription>
                <Form
                    v-bind="
                        destroy.form({
                            quadro: props.quadroId,
                            lista: lista.id,
                        })
                    "
                    :options="{ preserveScroll: true }"
                    @success="confirmandoExclusao = false"
                    #default="{ processing }"
                >
                    <DialogFooter class="gap-2">
                        <DialogClose as-child>
                            <Button type="button" variant="secondary">
                                {{ $t('Cancelar') }}
                            </Button>
                        </DialogClose>
                        <Button
                            type="submit"
                            variant="destructive"
                            :disabled="processing"
                        >
                            {{ $t('Excluir lista') }}
                        </Button>
                    </DialogFooter>
                </Form>
            </DialogContent>
        </Dialog>
    </section>
</template>
