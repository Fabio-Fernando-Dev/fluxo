<script setup lang="ts">
import { Form, Head, router, setLayoutProps } from '@inertiajs/vue3';
import { Check, Download, Pencil, X } from '@lucide/vue';
import { computed, ref, watch, watchEffect } from 'vue';
import Draggable from 'vuedraggable';
import ColunaLista from '@/components/quadros/ColunaLista.vue';
import JanelaCartao from '@/components/quadros/JanelaCartao.vue';
import NovaLista from '@/components/quadros/NovaLista.vue';
import PainelMembros from '@/components/quadros/PainelMembros.vue';
import InputError from '@/components/InputError.vue';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { inicio } from '@/routes';
import { exportar, show, update } from '@/routes/quadros';
import { mover as moverLista } from '@/routes/quadros/listas';
import type {
    Candidato,
    DetalheDoCartao,
    ListaDoQuadro,
    Membro,
    Papel,
    PodeNoQuadro,
} from '@/types/quadros';

const props = defineProps<{
    quadro: { id: number; nome: string };
    listas: ListaDoQuadro[];
    cartao: DetalheDoCartao | null;
    membros: Membro[];
    permissoes: string[];
    papeis: Papel[];
    candidatos: Candidato[];
}>();

// O nome do quadro muda, então o caminho de navegação é montado aqui.
watchEffect(() => {
    setLayoutProps({
        breadcrumbs: [
            { title: 'Início', href: inicio() },
            { title: props.quadro.nome, href: show(props.quadro.id) },
        ],
    });
});

const pode = (permissao: string): boolean =>
    props.permissoes.includes(permissao);

const podeRenomear = computed(() => pode('gerenciar_quadro'));
const podeNoQuadro = computed<PodeNoQuadro>(() => ({
    gerenciarListas: pode('gerenciar_listas'),
    editarCartoes: pode('editar_cartoes'),
    excluir: pode('excluir'),
}));
const editandoNome = ref(false);

// Cópia local das listas: o arrastar muda a tela na hora, e o servidor manda a
// ordem salva de volta (se recusar o movimento, a tela volta a ela).
const copiar = (listas: ListaDoQuadro[]): ListaDoQuadro[] =>
    listas.map((lista) => ({
        ...lista,
        cartoes: lista.cartoes.map((cartao) => ({ ...cartao })),
    }));
const listasLocais = ref<ListaDoQuadro[]>(copiar(props.listas));
watch(
    () => props.listas,
    (novas) => {
        listasLocais.value = copiar(novas);
    },
);

// Só a intenção vai ao servidor (D4): "logo depois da lista A", ou o início.
const aoMoverLista = (evento: {
    moved?: { element: ListaDoQuadro; newIndex: number };
}): void => {
    if (!evento.moved) {
        return;
    }

    const { element, newIndex } = evento.moved;
    const anterior = listasLocais.value[newIndex - 1];

    router.patch(
        moverLista.url({ quadro: props.quadro.id, lista: element.id }),
        { depois_de: anterior?.id ?? null },
        { preserveScroll: true, preserveState: true },
    );
};
</script>

<template>
    <Head :title="quadro.nome" />

    <div class="flex h-full min-h-0 flex-1 flex-col gap-4 px-4 py-6">
        <header class="flex flex-wrap items-center justify-between gap-4">
            <Form
                v-if="editandoNome"
                v-bind="update.form(quadro.id)"
                :options="{ preserveScroll: true }"
                class="flex flex-1 items-start gap-2"
                @success="editandoNome = false"
                v-slot="{ errors, processing }"
            >
                <div class="grid w-full max-w-md gap-1">
                    <Input
                        name="nome"
                        :default-value="quadro.nome"
                        required
                        maxlength="100"
                        v-focus
                        :aria-label="$t('Nome do quadro')"
                        @keydown.esc="editandoNome = false"
                    />
                    <InputError :message="errors.nome" />
                </div>
                <Button
                    type="submit"
                    size="icon"
                    :disabled="processing"
                    :aria-label="$t('Salvar')"
                >
                    <Check />
                </Button>
                <Button
                    type="button"
                    size="icon"
                    variant="ghost"
                    :aria-label="$t('Cancelar')"
                    @click="editandoNome = false"
                >
                    <X />
                </Button>
            </Form>

            <div v-else class="flex min-w-0 items-center gap-2">
                <h1
                    class="truncate text-xl font-semibold"
                    data-test="nome-do-quadro"
                >
                    {{ quadro.nome }}
                </h1>
                <Button
                    v-if="podeRenomear"
                    size="icon"
                    variant="ghost"
                    :aria-label="$t('Renomear quadro')"
                    data-test="renomear-quadro-button"
                    @click="editandoNome = true"
                >
                    <Pencil />
                </Button>
            </div>

            <div class="flex flex-wrap items-center gap-2">
                <!-- Download comum, fora do Inertia. -->
                <Button as-child variant="outline">
                    <a
                        :href="exportar.url(quadro.id)"
                        download
                        data-test="exportar-quadro"
                    >
                        <Download />
                        {{ $t('Exportar (JSON)') }}
                    </a>
                </Button>

                <PainelMembros
                    :quadro-id="quadro.id"
                    :membros="membros"
                    :papeis="papeis"
                    :candidatos="candidatos"
                    :pode-gerenciar="pode('gerenciar_membros')"
                />
            </div>
        </header>

        <Draggable
            v-model="listasLocais"
            item-key="id"
            group="listas"
            handle=".alca-lista"
            ghost-class="opacity-40"
            :disabled="!podeNoQuadro.gerenciarListas"
            :delay="200"
            :delay-on-touch-only="true"
            class="flex min-h-0 flex-1 items-start gap-3 overflow-x-auto pb-2"
            data-test="listas"
            @change="aoMoverLista"
        >
            <template #item="{ element }">
                <ColunaLista
                    :quadro-id="quadro.id"
                    :lista="element"
                    :pode="podeNoQuadro"
                />
            </template>

            <template #footer>
                <NovaLista
                    v-if="podeNoQuadro.gerenciarListas"
                    :quadro-id="quadro.id"
                />

                <p
                    v-else-if="listas.length === 0"
                    class="text-sm text-muted-foreground"
                >
                    {{ $t('Este quadro ainda não tem listas.') }}
                </p>
            </template>
        </Draggable>

        <JanelaCartao
            v-if="cartao"
            :key="cartao.id"
            :quadro-id="quadro.id"
            :cartao="cartao"
            :pode="podeNoQuadro"
        />
    </div>
</template>
