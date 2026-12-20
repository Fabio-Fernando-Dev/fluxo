<script setup lang="ts">
import { Head, Link, router } from '@inertiajs/vue3';
import { Button } from '@/components/ui/button';
import { logout } from '@/routes';

defineOptions({
    layout: {
        title: 'Conta aguardando aprovação',
        description:
            'Sua conta foi criada. Assim que o Administrador aprová-la, você poderá usar o Fluxo.',
    },
});

const sair = (): void => {
    router.flushAll();
};
</script>

<template>
    <Head title="Aguardando aprovação" />

    <div class="flex flex-col gap-3">
        <Button as-child class="w-full">
            <Link :href="$page.url" preserve-scroll>{{
                $t('Verificar de novo')
            }}</Link>
        </Button>

        <Button as-child variant="outline" class="w-full">
            <Link
                :href="logout()"
                as="button"
                data-test="logout-button"
                @click="sair"
            >
                {{ $t('Sair') }}
            </Link>
        </Button>
    </div>
</template>
