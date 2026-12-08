<script setup lang="ts">
import { Head, Link } from '@inertiajs/vue3';
import { Button } from '@/components/ui/button';
import { login } from '@/routes';

defineOptions({
    layout: {
        title: 'Link inválido ou expirado',
        description:
            'Este link não vale mais: ele pode ter vencido, já ter sido usado ou ter sido revogado. Peça um novo ao Administrador.',
    },
});
</script>

<template>
    <Head title="Link inválido ou expirado" />

    <Button as-child variant="outline" class="w-full">
        <Link :href="login()">{{ $t('Ir para o login') }}</Link>
    </Button>
</template>
