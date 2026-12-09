<script setup lang="ts">
import { Form } from '@inertiajs/vue3';
import { Plus } from '@lucide/vue';
import { ref } from 'vue';
import InputError from '@/components/InputError.vue';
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
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { Spinner } from '@/components/ui/spinner';
import { store } from '@/routes/quadros';

const aberto = ref(false);
</script>

<template>
    <Dialog v-model:open="aberto">
        <DialogTrigger as-child>
            <Button data-test="novo-quadro-button">
                <Plus />
                {{ $t('Novo quadro') }}
            </Button>
        </DialogTrigger>
        <DialogContent>
            <DialogTitle>{{ $t('Novo quadro') }}</DialogTitle>
            <DialogDescription>
                {{
                    $t(
                        'Você será o Gerente do quadro e poderá convidar outros membros.',
                    )
                }}
            </DialogDescription>
            <Form
                v-bind="store.form()"
                class="space-y-6"
                @success="aberto = false"
                v-slot="{ errors, processing }"
            >
                <div class="grid gap-2">
                    <Label for="nome-quadro">{{ $t('Nome') }}</Label>
                    <Input
                        id="nome-quadro"
                        name="nome"
                        required
                        maxlength="100"
                        v-focus
                        :placeholder="$t('Ex.: Projetos da equipe')"
                    />
                    <InputError :message="errors.nome" />
                </div>
                <DialogFooter class="gap-2">
                    <DialogClose as-child>
                        <Button type="button" variant="secondary">
                            {{ $t('Cancelar') }}
                        </Button>
                    </DialogClose>
                    <Button type="submit" :disabled="processing">
                        <Spinner v-if="processing" />
                        {{ $t('Criar quadro') }}
                    </Button>
                </DialogFooter>
            </Form>
        </DialogContent>
    </Dialog>
</template>
