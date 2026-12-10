<script setup lang="ts">
import { Form } from '@inertiajs/vue3';
import { Upload } from '@lucide/vue';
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
import { Label } from '@/components/ui/label';
import { Spinner } from '@/components/ui/spinner';
import { importar } from '@/routes/quadros';

const aberto = ref(false);
</script>

<template>
    <Dialog v-model:open="aberto">
        <DialogTrigger as-child>
            <Button variant="outline" data-test="importar-quadro-button">
                <Upload />
                {{ $t('Importar quadro') }}
            </Button>
        </DialogTrigger>
        <DialogContent>
            <DialogTitle>{{ $t('Importar quadro') }}</DialogTitle>
            <DialogDescription>
                {{
                    $t(
                        'Escolha um arquivo JSON exportado do Fluxo. Um quadro novo será criado com as listas e os cartões dele, e você será o Gerente.',
                    )
                }}
            </DialogDescription>
            <Form
                v-bind="importar.form()"
                class="space-y-6"
                @success="aberto = false"
                v-slot="{ errors, processing }"
            >
                <div class="grid gap-2">
                    <Label for="arquivo-quadro">{{ $t('Arquivo') }}</Label>
                    <input
                        id="arquivo-quadro"
                        name="arquivo"
                        type="file"
                        accept=".json,application/json"
                        required
                        class="text-sm file:mr-3 file:rounded-md file:border file:bg-background file:px-3 file:py-1.5 file:text-sm file:font-medium"
                    />
                    <InputError :message="errors.arquivo" />
                </div>
                <DialogFooter class="gap-2">
                    <DialogClose as-child>
                        <Button type="button" variant="secondary">
                            {{ $t('Cancelar') }}
                        </Button>
                    </DialogClose>
                    <Button type="submit" :disabled="processing">
                        <Spinner v-if="processing" />
                        {{ $t('Importar') }}
                    </Button>
                </DialogFooter>
            </Form>
        </DialogContent>
    </Dialog>
</template>
