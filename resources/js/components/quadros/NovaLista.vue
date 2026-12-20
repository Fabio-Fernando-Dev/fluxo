<script setup lang="ts">
import { Form } from '@inertiajs/vue3';
import { Plus, X } from '@lucide/vue';
import { ref } from 'vue';
import InputError from '@/components/InputError.vue';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { store } from '@/routes/quadros/listas';

defineProps<{
    quadroId: number;
}>();

const aberta = ref(false);
// Recria o campo depois de cada lista criada: limpa o texto e mantém o foco,
// para criar várias listas seguidas.
const envios = ref(0);
</script>

<template>
    <div class="w-72 shrink-0">
        <Form
            v-if="aberta"
            v-bind="store.form(quadroId)"
            :options="{ preserveScroll: true }"
            @success="envios++"
            class="space-y-2 rounded-xl bg-muted/60 p-2"
            v-slot="{ errors, processing }"
        >
            <Input
                :key="envios"
                name="nome"
                required
                maxlength="100"
                v-focus
                :placeholder="$t('Nome da lista')"
                @keydown.esc="aberta = false"
            />
            <InputError :message="errors.nome" />
            <div class="flex items-center gap-1">
                <Button type="submit" size="sm" :disabled="processing">
                    {{ $t('Adicionar lista') }}
                </Button>
                <Button
                    type="button"
                    size="icon"
                    variant="ghost"
                    class="size-8"
                    :aria-label="$t('Cancelar')"
                    @click="aberta = false"
                >
                    <X />
                </Button>
            </div>
        </Form>
        <Button
            v-else
            variant="outline"
            class="w-full justify-start border-dashed"
            data-test="nova-lista-button"
            @click="aberta = true"
        >
            <Plus />
            {{ $t('Adicionar lista') }}
        </Button>
    </div>
</template>
