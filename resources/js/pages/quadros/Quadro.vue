<script setup lang="ts">
import { Form, Head, setLayoutProps } from '@inertiajs/vue3';
import { Check, Pencil, X } from '@lucide/vue';
import { computed, ref, watchEffect } from 'vue';
import ColunaLista from '@/components/quadros/ColunaLista.vue';
import NovaLista from '@/components/quadros/NovaLista.vue';
import PainelMembros from '@/components/quadros/PainelMembros.vue';
import InputError from '@/components/InputError.vue';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { inicio } from '@/routes';
import { show, update } from '@/routes/quadros';
import type {
    Candidato,
    ListaDoQuadro,
    Membro,
    Papel,
    PodeNoQuadro,
} from '@/types/quadros';

const props = defineProps<{
    quadro: { id: number; nome: string };
    listas: ListaDoQuadro[];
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

            <PainelMembros
                :quadro-id="quadro.id"
                :membros="membros"
                :papeis="papeis"
                :candidatos="candidatos"
                :pode-gerenciar="pode('gerenciar_membros')"
            />
        </header>

        <div
            class="flex min-h-0 flex-1 items-start gap-3 overflow-x-auto pb-2"
            data-test="listas"
        >
            <ColunaLista
                v-for="lista in listas"
                :key="lista.id"
                :quadro-id="quadro.id"
                :lista="lista"
                :pode="podeNoQuadro"
            />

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
        </div>
    </div>
</template>
