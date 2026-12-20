<script setup lang="ts">
import { Form } from '@inertiajs/vue3';
import { ref } from 'vue';
import { Button } from '@/components/ui/button';
import {
    Dialog,
    DialogClose,
    DialogContent,
    DialogDescription,
    DialogFooter,
    DialogTitle,
    DialogTrigger,
} from '@/components/ui/dialog';
import type { RouteFormDefinition } from '@/wayfinder';

/**
 * Botão que pede confirmação antes de enviar um formulário.
 */
defineProps<{
    rotulo: string;
    titulo: string;
    descricao: string;
    confirmar: string;
    acao: RouteFormDefinition<'post'>;
    destrutiva?: boolean;
}>();

const aberto = ref(false);
</script>

<template>
    <Dialog v-model:open="aberto">
        <DialogTrigger as-child>
            <!-- O gatilho pode ser trocado, ex.: por um botão só com ícone. -->
            <slot name="gatilho">
                <Button variant="outline" size="sm">{{ rotulo }}</Button>
            </slot>
        </DialogTrigger>
        <DialogContent>
            <DialogTitle>{{ titulo }}</DialogTitle>
            <DialogDescription>{{ descricao }}</DialogDescription>
            <Form
                v-bind="acao"
                :options="{ preserveScroll: true }"
                @success="aberto = false"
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
                        :variant="destrutiva ? 'destructive' : 'default'"
                        :disabled="processing"
                    >
                        {{ confirmar }}
                    </Button>
                </DialogFooter>
            </Form>
        </DialogContent>
    </Dialog>
</template>
