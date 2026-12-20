<script setup lang="ts">
import { Form, router } from '@inertiajs/vue3';
import { UserPlus, Users } from '@lucide/vue';
import ConfirmarAcao from '@/components/ConfirmarAcao.vue';
import InputError from '@/components/InputError.vue';
import SelecaoNativa from '@/components/SelecaoNativa.vue';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { Label } from '@/components/ui/label';
import {
    Sheet,
    SheetContent,
    SheetDescription,
    SheetHeader,
    SheetTitle,
    SheetTrigger,
} from '@/components/ui/sheet';
import { destroy, store, update } from '@/routes/quadros/membros';
import type { Candidato, Membro, Papel } from '@/types/quadros';

const props = defineProps<{
    quadroId: number;
    membros: Membro[];
    papeis: Papel[];
    candidatos: Candidato[];
    podeGerenciar: boolean;
}>();

// O papel padrão de quem entra é o de menor acesso que ainda edita cartões.
const papelPadrao = (): number =>
    props.papeis.find((papel) => papel.nome === 'Usuário')?.id ??
    props.papeis[0]?.id ??
    0;

const mudarPapel = (membro: Membro, event: Event): void => {
    const select = event.target as HTMLSelectElement;

    router.patch(
        update.url({ quadro: props.quadroId, membro: membro.id }),
        { papel_id: Number(select.value) },
        {
            preserveScroll: true,
            // Se a mudança for recusada (ex.: último gestor), volta ao papel salvo.
            onFinish: () => {
                const atual = props.membros.find((m) => m.id === membro.id);
                select.value = String(atual?.papelId ?? membro.papelId);
            },
        },
    );
};
</script>

<template>
    <Sheet>
        <SheetTrigger as-child>
            <Button variant="outline" data-test="membros-button">
                <Users />
                {{ $t('Membros') }}
                <Badge variant="secondary">{{ membros.length }}</Badge>
            </Button>
        </SheetTrigger>
        <SheetContent class="flex w-full flex-col gap-0 sm:max-w-md">
            <SheetHeader>
                <SheetTitle>{{ $t('Membros do quadro') }}</SheetTitle>
                <SheetDescription>
                    {{
                        podeGerenciar
                            ? $t(
                                  'Adicione pessoas, mude o papel de cada uma ou tire alguém do quadro.',
                              )
                            : $t('Quem participa deste quadro.')
                    }}
                </SheetDescription>
            </SheetHeader>

            <div class="flex-1 space-y-6 overflow-y-auto px-4 pb-6">
                <Form
                    v-if="podeGerenciar && candidatos.length > 0"
                    v-bind="store.form(quadroId)"
                    :options="{ preserveScroll: true }"
                    reset-on-success
                    class="space-y-3 rounded-lg border p-3"
                    v-slot="{ errors, processing }"
                >
                    <div class="grid gap-2">
                        <Label for="novo-membro">{{
                            $t('Adicionar pessoa')
                        }}</Label>
                        <SelecaoNativa id="novo-membro" name="user_id" required>
                            <option value="" disabled selected>
                                {{ $t('Escolha uma pessoa') }}
                            </option>
                            <option
                                v-for="candidato in candidatos"
                                :key="candidato.id"
                                :value="candidato.id"
                            >
                                {{ candidato.nome }} ({{ candidato.email }})
                            </option>
                        </SelecaoNativa>
                        <InputError :message="errors.user_id" />
                    </div>
                    <div class="flex items-end gap-2">
                        <div class="grid flex-1 gap-2">
                            <Label for="papel-novo-membro">{{
                                $t('Papel')
                            }}</Label>
                            <SelecaoNativa
                                id="papel-novo-membro"
                                name="papel_id"
                                :value="papelPadrao()"
                            >
                                <option
                                    v-for="papel in papeis"
                                    :key="papel.id"
                                    :value="papel.id"
                                >
                                    {{ $t(papel.nome) }}
                                </option>
                            </SelecaoNativa>
                        </div>
                        <Button
                            type="submit"
                            :disabled="processing"
                            data-test="adicionar-membro-button"
                        >
                            <UserPlus />
                            {{ $t('Adicionar') }}
                        </Button>
                    </div>
                </Form>

                <ul class="divide-y rounded-lg border">
                    <li
                        v-for="membro in membros"
                        :key="membro.id"
                        class="flex flex-wrap items-center gap-3 p-3"
                        :data-test="`membro-${membro.userId}`"
                    >
                        <div class="min-w-0 flex-1">
                            <div class="flex items-center gap-2">
                                <span class="truncate font-medium">{{
                                    membro.nome
                                }}</span>
                                <Badge
                                    v-if="membro.desativado"
                                    variant="destructive"
                                    >{{ $t('Desativado') }}</Badge
                                >
                            </div>
                            <div class="truncate text-xs text-muted-foreground">
                                {{ membro.email }}
                            </div>
                        </div>

                        <template v-if="podeGerenciar">
                            <SelecaoNativa
                                class="w-36"
                                :value="membro.papelId"
                                :aria-label="
                                    $t('Papel de :nome', { nome: membro.nome })
                                "
                                @change="mudarPapel(membro, $event)"
                            >
                                <option
                                    v-for="papel in papeis"
                                    :key="papel.id"
                                    :value="papel.id"
                                >
                                    {{ $t(papel.nome) }}
                                </option>
                            </SelecaoNativa>
                            <ConfirmarAcao
                                :rotulo="$t('Remover do quadro')"
                                :titulo="
                                    $t('Tirar :nome do quadro?', {
                                        nome: membro.nome,
                                    })
                                "
                                :descricao="
                                    $t(
                                        'A pessoa deixa de ver o quadro. Ela pode ser adicionada de novo depois.',
                                    )
                                "
                                :confirmar="$t('Remover do quadro')"
                                :acao="
                                    destroy.form({
                                        quadro: quadroId,
                                        membro: membro.id,
                                    })
                                "
                                destrutiva
                            />
                        </template>
                        <Badge v-else variant="outline">{{
                            $t(membro.papel)
                        }}</Badge>
                    </li>
                </ul>
            </div>
        </SheetContent>
    </Sheet>
</template>
