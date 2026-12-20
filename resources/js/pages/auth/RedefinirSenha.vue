<script setup lang="ts">
import { Form, Head } from '@inertiajs/vue3';
import InputError from '@/components/InputError.vue';
import PasswordInput from '@/components/PasswordInput.vue';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { Spinner } from '@/components/ui/spinner';
import { salvar } from '@/routes/redefinir-senha';

defineOptions({
    layout: {
        title: 'Redefinir senha',
        description: 'Escolha uma nova senha para a sua conta.',
    },
});

const props = defineProps<{
    token: string;
    email: string;
}>();
</script>

<template>
    <Head title="Redefinir senha" />

    <Form
        v-bind="salvar.form(props.token)"
        :reset-on-success="['password', 'password_confirmation']"
        v-slot="{ errors, processing }"
        class="flex flex-col gap-6"
    >
        <div class="grid gap-6">
            <div class="grid gap-2">
                <Label for="email">{{ $t('Endereço de e-mail') }}</Label>
                <Input
                    id="email"
                    type="email"
                    :model-value="props.email"
                    autocomplete="username"
                    readonly
                />
            </div>

            <div class="grid gap-2">
                <Label for="password">{{ $t('Nova senha') }}</Label>
                <PasswordInput
                    id="password"
                    name="password"
                    required
                    v-focus
                    autocomplete="new-password"
                    :placeholder="$t('Nova senha')"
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
                data-test="redefinir-senha-button"
            >
                <Spinner v-if="processing" />
                {{ $t('Redefinir senha') }}
            </Button>
        </div>
    </Form>
</template>
