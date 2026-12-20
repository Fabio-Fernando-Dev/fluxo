<script setup lang="ts">
import { Form, Head } from '@inertiajs/vue3';
import InputError from '@/components/InputError.vue';
import PasswordInput from '@/components/PasswordInput.vue';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { Spinner } from '@/components/ui/spinner';
import { aceitar } from '@/routes/convite';

defineOptions({
    layout: {
        title: 'Crie sua conta',
        description:
            'Você foi convidado para o Fluxo. Depois de criar a conta, o Administrador precisa aprová-la.',
    },
});

const props = defineProps<{
    token: string;
}>();
</script>

<template>
    <Head title="Aceitar convite" />

    <Form
        v-bind="aceitar.form(props.token)"
        :reset-on-success="['password', 'password_confirmation']"
        v-slot="{ errors, processing }"
        class="flex flex-col gap-6"
    >
        <div class="grid gap-6">
            <div class="grid gap-2">
                <Label for="name">{{ $t('Nome') }}</Label>
                <Input
                    id="name"
                    name="name"
                    required
                    v-focus
                    autocomplete="name"
                    :placeholder="$t('Nome completo')"
                />
                <InputError :message="errors.name" />
            </div>

            <div class="grid gap-2">
                <Label for="email">{{ $t('Endereço de e-mail') }}</Label>
                <Input
                    id="email"
                    type="email"
                    name="email"
                    required
                    autocomplete="email"
                    :placeholder="$t('email@exemplo.com')"
                />
                <InputError :message="errors.email" />
            </div>

            <div class="grid gap-2">
                <Label for="password">{{ $t('Senha') }}</Label>
                <PasswordInput
                    id="password"
                    name="password"
                    required
                    autocomplete="new-password"
                    :placeholder="$t('Senha')"
                />
                <InputError :message="errors.password" />
            </div>

            <div class="grid gap-2">
                <Label for="password_confirmation">{{
                    $t('Confirmar senha')
                }}</Label>
                <PasswordInput
                    id="password_confirmation"
                    name="password_confirmation"
                    required
                    autocomplete="new-password"
                    :placeholder="$t('Confirmar senha')"
                />
                <InputError :message="errors.password_confirmation" />
            </div>

            <Button
                type="submit"
                class="mt-2 w-full"
                :disabled="processing"
                data-test="aceitar-convite-button"
            >
                <Spinner v-if="processing" />
                {{ $t('Criar conta') }}
            </Button>
        </div>
    </Form>
</template>
