<script setup lang="ts">
import { router } from '@inertiajs/vue3';
import { Check, Copy } from '@lucide/vue';
import { onUnmounted, ref } from 'vue';
import { Alert, AlertDescription } from '@/components/ui/alert';
import { Button } from '@/components/ui/button';
import {
    Dialog,
    DialogContent,
    DialogDescription,
    DialogFooter,
    DialogTitle,
} from '@/components/ui/dialog';
import { Input } from '@/components/ui/input';
import { useFormatarDataHora } from '@/lib/datas';
import type { LinkGerado } from '@/types/ui';

// O link chega uma única vez, como dado de flash (o banco só guarda o hash).
const link = ref<LinkGerado | null>(null);
const aberto = ref(false);
const copiado = ref(false);
const campo = ref<InstanceType<typeof Input> | null>(null);
const formatarDataHora = useFormatarDataHora();

const pararDeOuvir = router.on('flash', (event) => {
    const novo = event.detail.flash.linkGerado;

    if (novo) {
        link.value = novo;
        copiado.value = false;
        aberto.value = true;
    }
});

onUnmounted(pararDeOuvir);

const copiar = async (): Promise<void> => {
    if (!link.value) {
        return;
    }

    try {
        await navigator.clipboard.writeText(link.value.url);
        copiado.value = true;
    } catch {
        // Sem acesso à área de transferência: seleciona o texto para copiar à mão.
        const elemento =
            (campo.value?.$el as HTMLInputElement | undefined) ?? null;
        elemento?.select();
    }
};

const selecionar = (event: FocusEvent): void => {
    (event.target as HTMLInputElement).select();
};
</script>

<template>
    <Dialog v-model:open="aberto">
        <DialogContent v-if="link" data-test="modal-link-gerado">
            <DialogTitle>
                {{
                    link.tipo === 'convite'
                        ? $t('Convite gerado')
                        : $t('Link de senha para :nome', {
                              nome: link.para ?? '',
                          })
                }}
            </DialogTitle>
            <DialogDescription>
                {{
                    link.tipo === 'convite'
                        ? $t(
                              'Envie este link para a pessoa convidada. Ele vale para uma única conta, até :data.',
                              { data: formatarDataHora(link.expiraEm) },
                          )
                        : $t(
                              'Envie este link para a pessoa. Ele vale para uma única troca de senha, até :data.',
                              { data: formatarDataHora(link.expiraEm) },
                          )
                }}
            </DialogDescription>

            <div class="flex gap-2">
                <Input
                    ref="campo"
                    :model-value="link.url"
                    readonly
                    class="font-mono text-xs"
                    data-test="link-gerado"
                    @focus="selecionar"
                />
                <Button
                    type="button"
                    variant="outline"
                    size="icon"
                    :aria-label="$t('Copiar link')"
                    @click="copiar"
                >
                    <Check v-if="copiado" />
                    <Copy v-else />
                </Button>
            </div>

            <Alert>
                <AlertDescription>
                    {{
                        $t(
                            'Este link aparece só agora. Depois de fechar esta janela, não será possível vê-lo de novo; se precisar, gere outro.',
                        )
                    }}
                </AlertDescription>
            </Alert>

            <DialogFooter>
                <Button type="button" @click="aberto = false">
                    {{ $t('Fechar') }}
                </Button>
            </DialogFooter>
        </DialogContent>
    </Dialog>
</template>
