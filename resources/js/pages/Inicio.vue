<script setup lang="ts">
import { Head, Link } from '@inertiajs/vue3';
import { Archive, Users } from '@lucide/vue';
import ImportarQuadro from '@/components/quadros/ImportarQuadro.vue';
import NovoQuadro from '@/components/quadros/NovoQuadro.vue';
import Heading from '@/components/Heading.vue';
import { inicio } from '@/routes';
import { show } from '@/routes/quadros';

type ResumoDoQuadro = {
    id: number;
    nome: string;
    membros: number;
};

defineProps<{
    quadros: ResumoDoQuadro[];
    arquivados: ResumoDoQuadro[];
}>();

defineOptions({
    layout: {
        breadcrumbs: [
            {
                title: 'Início',
                href: inicio(),
            },
        ],
    },
});
</script>

<template>
    <Head title="Início" />

    <div class="space-y-10 px-4 py-6">
        <section class="space-y-4">
            <div class="flex flex-wrap items-start justify-between gap-4">
                <Heading
                    variant="small"
                    :title="$t('Seus quadros')"
                    :description="$t('Quadros dos quais você é membro.')"
                />
                <div class="flex flex-wrap gap-2">
                    <ImportarQuadro />
                    <NovoQuadro />
                </div>
            </div>

            <p
                v-if="quadros.length === 0"
                class="rounded-lg border border-dashed p-8 text-center text-sm text-muted-foreground"
            >
                {{
                    $t(
                        'Você ainda não participa de nenhum quadro. Crie o primeiro.',
                    )
                }}
            </p>

            <div
                v-else
                class="grid gap-4 sm:grid-cols-2 lg:grid-cols-3 xl:grid-cols-4"
            >
                <Link
                    v-for="quadro in quadros"
                    :key="quadro.id"
                    :href="show(quadro.id)"
                    class="flex h-28 flex-col justify-between rounded-xl border bg-card p-4 transition-colors hover:bg-accent"
                    :data-test="`quadro-${quadro.id}`"
                >
                    <span class="line-clamp-2 font-medium break-words">{{
                        quadro.nome
                    }}</span>
                    <span
                        class="flex items-center gap-1 text-xs text-muted-foreground"
                    >
                        <Users class="size-3.5" />
                        {{
                            $tChoice(':n membro|:n membros', quadro.membros, {
                                n: String(quadro.membros),
                            })
                        }}
                    </span>
                </Link>
            </div>
        </section>

        <section class="space-y-4">
            <Heading
                variant="small"
                :title="$t('Quadros arquivados')"
                :description="
                    $t(
                        'Ficam só para leitura. Quem tem a permissão pode desarquivar.',
                    )
                "
            />

            <p
                v-if="arquivados.length === 0"
                class="text-sm text-muted-foreground"
            >
                {{ $t('Nenhum quadro arquivado.') }}
            </p>

            <div
                v-else
                class="grid gap-4 sm:grid-cols-2 lg:grid-cols-3 xl:grid-cols-4"
            >
                <Link
                    v-for="quadro in arquivados"
                    :key="quadro.id"
                    :href="show(quadro.id)"
                    class="flex h-20 items-center gap-2 rounded-xl border border-dashed p-4 text-muted-foreground hover:bg-accent"
                >
                    <Archive class="size-4" />
                    <span class="line-clamp-2 break-words">{{
                        quadro.nome
                    }}</span>
                </Link>
            </div>
        </section>
    </div>
</template>
