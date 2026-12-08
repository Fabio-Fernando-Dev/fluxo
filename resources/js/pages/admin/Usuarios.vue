<script setup lang="ts">
import { Form, Head } from '@inertiajs/vue3';
import { UserPlus } from '@lucide/vue';
import LinkAcessoController from '@/actions/App/Http/Controllers/Admin/LinkAcessoController';
import UsuarioController from '@/actions/App/Http/Controllers/Admin/UsuarioController';
import ConfirmarAcao from '@/components/admin/ConfirmarAcao.vue';
import ModalLinkGerado from '@/components/admin/ModalLinkGerado.vue';
import Heading from '@/components/Heading.vue';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { useFormatarDataHora } from '@/lib/datas';
import { index } from '@/routes/admin/usuarios';

type Usuario = {
    id: number;
    nome: string;
    email: string;
    ehAdmin: boolean;
    situacao: 'ativo' | 'desativado';
    doisFatores: boolean;
};

type Pendente = {
    id: number;
    nome: string;
    email: string;
    criadoEm: string;
};

type LinkEmAberto = {
    id: number;
    para?: string | null;
    criadoPor: string | null;
    criadoEm: string;
    expiraEm: string;
};

defineProps<{
    usuarios: Usuario[];
    pendentes: Pendente[];
    convites: LinkEmAberto[];
    linksSenha: LinkEmAberto[];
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

const formatarDataHora = useFormatarDataHora();
</script>

<template>
    <Head title="Administração: usuários" />

    <ModalLinkGerado />

    <div class="space-y-10 px-4 py-6">
        <section v-if="pendentes.length > 0" class="space-y-4">
            <Heading
                variant="small"
                :title="$t('Contas aguardando aprovação')"
                :description="
                    $t(
                        'Criadas por convite. Contas não aprovadas em 7 dias são apagadas automaticamente.',
                    )
                "
            />

            <div class="overflow-x-auto rounded-lg border">
                <table class="w-full text-sm">
                    <thead class="bg-muted/50 text-left text-muted-foreground">
                        <tr>
                            <th class="px-4 py-3 font-medium">
                                {{ $t('Nome') }}
                            </th>
                            <th class="px-4 py-3 font-medium">
                                {{ $t('E-mail') }}
                            </th>
                            <th class="px-4 py-3 font-medium">
                                {{ $t('Criada em') }}
                            </th>
                            <th class="px-4 py-3 font-medium">
                                <span class="sr-only">{{ $t('Ações') }}</span>
                            </th>
                        </tr>
                    </thead>
                    <tbody>
                        <tr
                            v-for="pendente in pendentes"
                            :key="pendente.id"
                            class="border-t"
                            :data-test="`pendente-${pendente.id}`"
                        >
                            <td class="px-4 py-3 font-medium">
                                {{ pendente.nome }}
                            </td>
                            <td class="px-4 py-3 text-muted-foreground">
                                {{ pendente.email }}
                            </td>
                            <td class="px-4 py-3 text-muted-foreground">
                                {{ formatarDataHora(pendente.criadoEm) }}
                            </td>
                            <td class="px-4 py-3">
                                <div class="flex flex-wrap justify-end gap-2">
                                    <Form
                                        v-bind="
                                            UsuarioController.aprovar.form(
                                                pendente.id,
                                            )
                                        "
                                        :options="{ preserveScroll: true }"
                                        #default="{ processing }"
                                    >
                                        <Button
                                            type="submit"
                                            size="sm"
                                            :disabled="processing"
                                        >
                                            {{ $t('Aprovar') }}
                                        </Button>
                                    </Form>
                                    <ConfirmarAcao
                                        :rotulo="$t('Recusar')"
                                        :titulo="
                                            $t('Recusar a conta de :nome?', {
                                                nome: pendente.nome,
                                            })
                                        "
                                        :descricao="
                                            $t(
                                                'A conta é apagada. Para entrar no Fluxo, a pessoa vai precisar de um novo convite.',
                                            )
                                        "
                                        :confirmar="$t('Recusar conta')"
                                        :acao="
                                            UsuarioController.recusar.form(
                                                pendente.id,
                                            )
                                        "
                                        destrutiva
                                    />
                                </div>
                            </td>
                        </tr>
                    </tbody>
                </table>
            </div>
        </section>

        <section class="space-y-4">
            <div class="flex flex-wrap items-start justify-between gap-4">
                <Heading
                    variant="small"
                    :title="$t('Usuários')"
                    :description="
                        $t(
                            'Contas do sistema. Contas desativadas perdem o acesso na hora.',
                        )
                    "
                />
                <Form
                    v-bind="LinkAcessoController.convidar.form()"
                    :options="{ preserveScroll: true }"
                    #default="{ processing }"
                >
                    <Button
                        type="submit"
                        :disabled="processing"
                        data-test="convidar-button"
                    >
                        <UserPlus />
                        {{ $t('Convidar') }}
                    </Button>
                </Form>
            </div>

            <div class="overflow-x-auto rounded-lg border">
                <table class="w-full text-sm">
                    <thead class="bg-muted/50 text-left text-muted-foreground">
                        <tr>
                            <th class="px-4 py-3 font-medium">
                                {{ $t('Nome') }}
                            </th>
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
                                    :variant="
                                        usuario.situacao === 'ativo'
                                            ? 'secondary'
                                            : 'destructive'
                                    "
                                >
                                    {{
                                        usuario.situacao === 'ativo'
                                            ? $t('Ativo')
                                            : $t('Desativado')
                                    }}
                                </Badge>
                            </td>
                            <td class="px-4 py-3 text-muted-foreground">
                                {{
                                    usuario.doisFatores
                                        ? $t('Ativo')
                                        : $t('Inativo')
                                }}
                            </td>
                            <td class="px-4 py-3">
                                <div
                                    v-if="usuario.situacao === 'ativo'"
                                    class="flex flex-wrap justify-end gap-2"
                                >
                                    <ConfirmarAcao
                                        :rotulo="$t('Gerar link de senha')"
                                        :titulo="
                                            $t(
                                                'Gerar link de senha para :nome?',
                                                { nome: usuario.nome },
                                            )
                                        "
                                        :descricao="
                                            $t(
                                                'O link permite trocar a senha uma única vez, por 4 horas. Links anteriores desta conta deixam de valer. Ao trocar a senha, a pessoa é desconectada de todos os dispositivos.',
                                            )
                                        "
                                        :confirmar="$t('Gerar link')"
                                        :acao="
                                            UsuarioController.gerarLinkSenha.form(
                                                usuario.id,
                                            )
                                        "
                                    />
                                    <ConfirmarAcao
                                        v-if="!usuario.ehAdmin"
                                        :rotulo="$t('Desativar')"
                                        :titulo="
                                            $t('Desativar a conta de :nome?', {
                                                nome: usuario.nome,
                                            })
                                        "
                                        :descricao="
                                            $t(
                                                'A pessoa perde o acesso na hora e é desconectada de todos os dispositivos. Ela continua aparecendo nos quadros e no histórico, marcada como desativada. A conta pode ser reativada depois.',
                                            )
                                        "
                                        :confirmar="$t('Desativar conta')"
                                        :acao="
                                            UsuarioController.desativar.form(
                                                usuario.id,
                                            )
                                        "
                                        destrutiva
                                    />
                                </div>

                                <Form
                                    v-else
                                    v-bind="
                                        UsuarioController.reativar.form(
                                            usuario.id,
                                        )
                                    "
                                    :options="{ preserveScroll: true }"
                                    class="flex justify-end"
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
        </section>

        <section class="space-y-4">
            <Heading
                variant="small"
                :title="$t('Links em aberto')"
                :description="
                    $t(
                        'Convites e links de senha que ainda não foram usados nem venceram.',
                    )
                "
            />

            <p
                v-if="convites.length === 0 && linksSenha.length === 0"
                class="text-sm text-muted-foreground"
            >
                {{ $t('Nenhum link em aberto.') }}
            </p>

            <div v-else class="overflow-x-auto rounded-lg border">
                <table class="w-full text-sm">
                    <thead class="bg-muted/50 text-left text-muted-foreground">
                        <tr>
                            <th class="px-4 py-3 font-medium">
                                {{ $t('Tipo') }}
                            </th>
                            <th class="px-4 py-3 font-medium">
                                {{ $t('Gerado por') }}
                            </th>
                            <th class="px-4 py-3 font-medium">
                                {{ $t('Gerado em') }}
                            </th>
                            <th class="px-4 py-3 font-medium">
                                {{ $t('Vence em') }}
                            </th>
                            <th class="px-4 py-3 font-medium">
                                <span class="sr-only">{{ $t('Ações') }}</span>
                            </th>
                        </tr>
                    </thead>
                    <tbody>
                        <tr
                            v-for="link in [...convites, ...linksSenha]"
                            :key="link.id"
                            class="border-t"
                            :data-test="`link-${link.id}`"
                        >
                            <td class="px-4 py-3">
                                {{
                                    link.para === undefined
                                        ? $t('Convite')
                                        : $t('Senha de :nome', {
                                              nome: link.para ?? '',
                                          })
                                }}
                            </td>
                            <td class="px-4 py-3 text-muted-foreground">
                                {{ link.criadoPor ?? '—' }}
                            </td>
                            <td class="px-4 py-3 text-muted-foreground">
                                {{ formatarDataHora(link.criadoEm) }}
                            </td>
                            <td class="px-4 py-3 text-muted-foreground">
                                {{ formatarDataHora(link.expiraEm) }}
                            </td>
                            <td class="px-4 py-3">
                                <Form
                                    v-bind="
                                        LinkAcessoController.revogar.form(
                                            link.id,
                                        )
                                    "
                                    :options="{ preserveScroll: true }"
                                    class="flex justify-end"
                                    #default="{ processing }"
                                >
                                    <Button
                                        type="submit"
                                        variant="outline"
                                        size="sm"
                                        :disabled="processing"
                                    >
                                        {{ $t('Revogar') }}
                                    </Button>
                                </Form>
                            </td>
                        </tr>
                    </tbody>
                </table>
            </div>
        </section>
    </div>
</template>
