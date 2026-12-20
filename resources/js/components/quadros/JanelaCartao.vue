<script setup lang="ts">
import { router } from '@inertiajs/vue3';
import { AlignLeft, CalendarDays, X } from '@lucide/vue';
import { ref, watch } from 'vue';
import InputError from '@/components/InputError.vue';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import {
    Dialog,
    DialogContent,
    DialogDescription,
    DialogTitle,
} from '@/components/ui/dialog';
import { useFormatarDataHora, useFormatarDia } from '@/lib/datas';
import { show as abrirQuadro } from '@/routes/quadros';
import { descricao, entrega, update } from '@/routes/quadros/cartoes';
import type { DetalheDoCartao, PodeNoQuadro } from '@/types/quadros';

const props = defineProps<{
    quadroId: number;
    cartao: DetalheDoCartao;
    pode: PodeNoQuadro;
}>();

const formatarDia = useFormatarDia();
const formatarDataHora = useFormatarDataHora();
const erros = ref<Record<string, string>>({});
const editandoDescricao = ref(false);
const textoDescricao = ref(props.cartao.descricao ?? '');

watch(
    () => props.cartao.descricao,
    (nova) => {
        if (!editandoDescricao.value) {
            textoDescricao.value = nova ?? '';
        }
    },
);

const enderecoDoCartao = { quadro: props.quadroId, cartao: props.cartao.id };

// Cada campo é salvo ao sair dele (D79). Na data, isso também evita salvar
// um ano pela metade enquanto ele é digitado (0002, 0020, 0202…). "async"
// deixa o salvamento terminar mesmo se a janela for fechada logo em seguida.
const salvar = (url: string, dados: Record<string, string | null>): void => {
    router.patch(url, dados, {
        preserveScroll: true,
        preserveState: true,
        async: true,
        onSuccess: () => {
            erros.value = {};
        },
        onError: (novos) => {
            erros.value = novos;
        },
    });
};

const salvarTitulo = (evento: FocusEvent): void => {
    const campo = evento.target as HTMLTextAreaElement;
    const titulo = campo.value.trim();

    if (titulo === '' || titulo === props.cartao.titulo) {
        campo.value = props.cartao.titulo;

        return;
    }

    salvar(update.url(enderecoDoCartao), { titulo });
};

const salvarDescricao = (): void => {
    editandoDescricao.value = false;

    if (textoDescricao.value === (props.cartao.descricao ?? '')) {
        return;
    }

    salvar(descricao.url(enderecoDoCartao), {
        descricao: textoDescricao.value,
    });
};

const salvarEntrega = (dia: string | null): void => {
    if (dia === props.cartao.entrega) {
        return;
    }

    salvar(entrega.url(enderecoDoCartao), { data_entrega: dia });
};

// Clicar na descrição abre a edição, mas clicar num link dela só abre o link.
const editarDescricao = (evento: MouseEvent): void => {
    if (
        !props.pode.editarCartoes ||
        (evento.target as HTMLElement).closest('a')
    ) {
        return;
    }

    editandoDescricao.value = true;
};

// Ao abrir, o foco vai para o botão de fechar, e não para o título, para
// nada ser editado sem querer.
const botaoFechar = ref<InstanceType<typeof Button> | null>(null);
const focarFechar = (evento: Event): void => {
    evento.preventDefault();
    (botaoFechar.value?.$el as HTMLElement | undefined)?.focus();
};

const fechar = (): void => {
    router.visit(abrirQuadro.url(props.quadroId), {
        preserveScroll: true,
        preserveState: true,
    });
};

// Esc dentro de um campo só sai do campo (o que salva); fora, fecha a janela.
const aoApertarEsc = (evento: KeyboardEvent): void => {
    const ativo = document.activeElement;

    if (
        ativo instanceof HTMLInputElement ||
        ativo instanceof HTMLTextAreaElement
    ) {
        evento.preventDefault();
        ativo.blur();
    }
};
</script>

<template>
    <Dialog :open="true" @update:open="(aberta) => !aberta && fechar()">
        <DialogContent
            class="max-h-[calc(100dvh-2rem)] overflow-y-auto sm:max-w-2xl"
            :show-close-button="false"
            :data-test="`janela-cartao-${cartao.id}`"
            @escape-key-down="aoApertarEsc"
            @open-auto-focus="focarFechar"
        >
            <div class="flex items-start gap-2">
                <div class="grid flex-1 gap-1">
                    <DialogTitle
                        v-if="!pode.editarCartoes"
                        class="px-2 text-lg break-words"
                    >
                        {{ cartao.titulo }}
                    </DialogTitle>
                    <template v-else>
                        <DialogTitle class="sr-only">{{
                            cartao.titulo
                        }}</DialogTitle>
                        <!-- Cresce com o título; Enter sai do campo (e salva). -->
                        <textarea
                            :key="cartao.titulo"
                            :value="cartao.titulo"
                            required
                            rows="1"
                            maxlength="255"
                            class="field-sizing-content w-full resize-none rounded-md border border-transparent bg-transparent px-2 py-1 text-lg font-semibold break-words hover:border-input focus-visible:border-ring focus-visible:ring-[3px] focus-visible:ring-ring/50 focus-visible:outline-none"
                            :aria-label="$t('Título do cartão')"
                            data-test="titulo-do-cartao"
                            @blur="salvarTitulo"
                            @keydown.enter.prevent="
                                ($event.target as HTMLTextAreaElement).blur()
                            "
                        />
                    </template>
                    <InputError :message="erros.titulo" />
                    <DialogDescription class="px-2">
                        {{ $t('Na lista :lista', { lista: cartao.lista }) }}
                    </DialogDescription>
                </div>
                <Button
                    ref="botaoFechar"
                    size="icon"
                    variant="ghost"
                    :aria-label="$t('Fechar')"
                    @click="fechar"
                >
                    <X />
                </Button>
            </div>

            <section class="grid gap-2 px-2">
                <h3 class="flex items-center gap-2 text-sm font-semibold">
                    <CalendarDays class="size-4" />
                    {{ $t('Data de entrega') }}
                </h3>
                <div class="flex flex-wrap items-center gap-2">
                    <input
                        v-if="pode.editarCartoes"
                        type="date"
                        :value="cartao.entrega ?? ''"
                        class="h-9 rounded-md border border-input bg-transparent px-3 text-sm shadow-xs"
                        :aria-label="$t('Data de entrega')"
                        data-test="data-de-entrega"
                        @blur="
                            salvarEntrega(
                                ($event.target as HTMLInputElement).value ||
                                    null,
                            )
                        "
                        @keydown.enter.prevent="
                            ($event.target as HTMLInputElement).blur()
                        "
                    />
                    <span v-if="cartao.entrega" class="text-sm">
                        {{ formatarDia(cartao.entrega, 'longa') }}
                    </span>
                    <span
                        v-else-if="!pode.editarCartoes"
                        class="text-sm text-muted-foreground"
                    >
                        {{ $t('Sem data de entrega') }}
                    </span>
                    <Badge v-if="cartao.atrasado" variant="destructive">
                        {{ $t('Atrasado') }}
                    </Badge>
                    <Button
                        v-if="pode.editarCartoes && cartao.entrega"
                        variant="ghost"
                        size="sm"
                        @click="salvarEntrega(null)"
                    >
                        {{ $t('Remover data') }}
                    </Button>
                </div>
                <InputError :message="erros.data_entrega" />
            </section>

            <section class="grid gap-2 px-2">
                <h3 class="flex items-center gap-2 text-sm font-semibold">
                    <AlignLeft class="size-4" />
                    {{ $t('Descrição') }}
                </h3>

                <template v-if="editandoDescricao">
                    <textarea
                        v-model="textoDescricao"
                        v-focus
                        rows="10"
                        maxlength="20000"
                        class="w-full rounded-md border border-input bg-transparent px-3 py-2 text-sm shadow-xs focus-visible:ring-[3px] focus-visible:ring-ring/50 focus-visible:outline-none"
                        :aria-label="$t('Descrição')"
                        data-test="descricao-do-cartao"
                        @blur="salvarDescricao"
                    />
                    <p class="text-xs text-muted-foreground">
                        {{
                            $t(
                                'Aceita Markdown: **negrito**, *itálico*, listas, [links](https://…), `código` e tabelas. Salva ao sair do campo.',
                            )
                        }}
                    </p>
                </template>

                <div
                    v-else-if="cartao.descricaoHtml"
                    class="markdown rounded-md px-2 py-1 text-sm"
                    :class="{
                        'cursor-text hover:bg-muted/60': pode.editarCartoes,
                    }"
                    data-test="descricao-formatada"
                    @click="editarDescricao"
                    v-html="cartao.descricaoHtml"
                />

                <button
                    v-else-if="pode.editarCartoes"
                    type="button"
                    class="rounded-md bg-muted/60 px-3 py-6 text-left text-sm text-muted-foreground hover:bg-muted"
                    @click="editandoDescricao = true"
                >
                    {{ $t('Adicionar uma descrição…') }}
                </button>

                <p v-else class="text-sm text-muted-foreground">
                    {{ $t('Sem descrição.') }}
                </p>
                <InputError :message="erros.descricao" />
            </section>

            <p
                v-if="cartao.criadoEm"
                class="px-2 text-xs text-muted-foreground"
            >
                {{
                    cartao.criador
                        ? $t('Criado por :nome em :data', {
                              nome: cartao.criador,
                              data: formatarDataHora(cartao.criadoEm),
                          })
                        : $t('Criado em :data', {
                              data: formatarDataHora(cartao.criadoEm),
                          })
                }}
            </p>
        </DialogContent>
    </Dialog>
</template>
