<script setup lang="ts">
import { Form, Head } from '@inertiajs/vue3';
import UsuarioController from '@/actions/App/Http/Controllers/Admin/UsuarioController';
import Heading from '@/components/Heading.vue';
import { Badge } from '@/components/ui/badge';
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
import { index } from '@/routes/admin/usuarios';

type Situacao = 'ativo' | 'pendente' | 'desativado';

type Usuario = {
    id: number;
    nome: string;
    email: string;
    ehAdmin: boolean;
    situacao: Situacao;
    doisFatores: boolean;
};

defineProps<{
    usuarios: Usuario[];
}>();

defineOptions({
    layout: {
        breadcrumbs: [
            {
                title: 'Administração: usuários',
                href: index(),
            },
        ],
    },
});

const rotuloDaSituacao: Record<Situacao, string> = {
    ativo: 'Ativo',
    pendente: 'Pendente',
    desativado: 'Desativado',
};

const varianteDaSituacao: Record<
    Situacao,
    'secondary' | 'outline' | 'destructive'
> = {
    ativo: 'secondary',
    pendente: 'outline',
    desativado: 'destructive',
};
</script>

<template>
    <Head title="Administração: usuários" />

    <div class="space-y-6 px-4 py-6">
        <Heading
            :title="$t('Usuários')"
            :description="
                $t(
                    'Contas do sistema. Contas desativadas perdem o acesso na hora.',
                )
            "
        />

        <div class="overflow-x-auto rounded-lg border">
            <table class="w-full text-sm">
                <thead class="bg-muted/50 text-left text-muted-foreground">
                    <tr>
                        <th class="px-4 py-3 font-medium">{{ $t('Nome') }}</th>
                        <th class="px-4 py-3 font-medium">
                            {{ $t('E-mail') }}
                        </th>
                        <th class="px-4 py-3 font-medium">
                            {{ $t('Situação') }}
                        </th>
                        <th class="px-4 py-3 font-medium">2FA</th>
                        <th class="px-4 py-3 font-medium">
                            <span class="sr-only">{{ $t('Ações') }}</span>
                        </th>
                    </tr>
                </thead>
                <tbody>
                    <tr
                        v-for="usuario in usuarios"
                        :key="usuario.id"
                        class="border-t"
                        :data-test="`usuario-${usuario.id}`"
                    >
                        <td class="px-4 py-3">
                            <div class="flex items-center gap-2">
                                <span class="font-medium">{{
                                    usuario.nome
                                }}</span>
                                <Badge v-if="usuario.ehAdmin">{{
                                    $t('Administrador')
                                }}</Badge>
                            </div>
                        </td>
                        <td class="px-4 py-3 text-muted-foreground">
                            {{ usuario.email }}
                        </td>
                        <td class="px-4 py-3">
                            <Badge
                                :variant="varianteDaSituacao[usuario.situacao]"
                            >
                                {{ $t(rotuloDaSituacao[usuario.situacao]) }}
                            </Badge>
                        </td>
                        <td class="px-4 py-3 text-muted-foreground">
                            {{
                                usuario.doisFatores
                                    ? $t('Ativo')
                                    : $t('Inativo')
                            }}
                        </td>
                        <td class="px-4 py-3 text-right">
                            <Dialog
                                v-if="
                                    usuario.situacao !== 'desativado' &&
                                    !usuario.ehAdmin
                                "
                            >
                                <DialogTrigger as-child>
                                    <Button variant="outline" size="sm">
                                        {{ $t('Desativar') }}
                                    </Button>
                                </DialogTrigger>
                                <DialogContent>
                                    <DialogTitle>
                                        {{
                                            $t('Desativar a conta de :nome?', {
                                                nome: usuario.nome,
                                            })
                                        }}
                                    </DialogTitle>
                                    <DialogDescription>
                                        {{
                                            $t(
                                                'A pessoa perde o acesso na hora e é desconectada de todos os dispositivos. Ela continua aparecendo nos quadros e no histórico, marcada como desativada. A conta pode ser reativada depois.',
                                            )
                                        }}
                                    </DialogDescription>
                                    <Form
                                        v-bind="
                                            UsuarioController.desativar.form(
                                                usuario.id,
                                            )
                                        "
                                        :options="{ preserveScroll: true }"
                                        #default="{ processing }"
                                    >
                                        <DialogFooter class="gap-2">
                                            <DialogClose as-child>
                                                <Button
                                                    type="button"
                                                    variant="secondary"
                                                >
                                                    {{ $t('Cancelar') }}
                                                </Button>
                                            </DialogClose>
                                            <Button
                                                type="submit"
                                                variant="destructive"
                                                :disabled="processing"
                                            >
                                                {{ $t('Desativar conta') }}
                                            </Button>
                                        </DialogFooter>
                                    </Form>
                                </DialogContent>
                            </Dialog>

                            <Form
                                v-else-if="usuario.situacao === 'desativado'"
                                v-bind="
                                    UsuarioController.reativar.form(usuario.id)
                                "
                                :options="{ preserveScroll: true }"
                                #default="{ processing }"
                            >
                                <Button
                                    type="submit"
                                    variant="outline"
                                    size="sm"
                                    :disabled="processing"
                                >
                                    {{ $t('Reativar') }}
                                </Button>
                            </Form>
                        </td>
                    </tr>
                </tbody>
            </table>
        </div>
    </div>
</template>
