<script setup lang="ts">
import { Form, Head, usePage } from '@inertiajs/vue3';
import { computed } from 'vue';
import ProfileController from '@/actions/App/Http/Controllers/Settings/ProfileController';
import Heading from '@/components/Heading.vue';
import InputError from '@/components/InputError.vue';
import SelecaoNativa from '@/components/SelecaoNativa.vue';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { edit } from '@/routes/profile';

defineOptions({
    layout: {
        breadcrumbs: [
            {
                title: 'Configurações do perfil',
                href: edit(),
            },
        ],
    },
});

defineProps<{
    idiomas: string[];
    fusosHorarios: string[];
}>();

const page = usePage();
const user = computed(() => page.props.auth.user);

// Cada idioma aparece no próprio idioma, como é costume em seletores de idioma.
const nomesDosIdiomas: Record<string, string> = {
    pt_BR: 'Português (Brasil)',
    en: 'English',
    es: 'Español',
};

const fusoDoNavegador = Intl.DateTimeFormat().resolvedOptions().timeZone;
</script>

<template>
    <Head title="Configurações do perfil" />

    <h1 class="sr-only">{{ $t('Configurações do perfil') }}</h1>

    <div class="flex flex-col space-y-6">
        <Heading
            variant="small"
            :title="$t('Perfil')"
            :description="
                $t('Atualize seu nome, e-mail, idioma e fuso horário')
            "
        />

        <Form
            v-bind="ProfileController.update.form()"
            class="space-y-6"
            v-slot="{ errors, processing }"
        >
            <div class="grid gap-2">
                <Label for="name">{{ $t('Nome') }}</Label>
                <Input
                    id="name"
                    class="mt-1 block w-full"
                    name="name"
                    :default-value="user.name"
                    required
                    autocomplete="name"
                    :placeholder="$t('Nome completo')"
                />
                <InputError class="mt-2" :message="errors.name" />
            </div>

            <div class="grid gap-2">
                <Label for="email">{{ $t('Endereço de e-mail') }}</Label>
                <Input
                    id="email"
                    type="email"
                    class="mt-1 block w-full"
                    name="email"
                    :default-value="user.email"
                    required
                    autocomplete="username"
                    :placeholder="$t('Endereço de e-mail')"
                />
                <InputError class="mt-2" :message="errors.email" />
            </div>

            <div class="grid gap-2">
                <Label for="idioma">{{ $t('Idioma') }}</Label>
                <SelecaoNativa
                    id="idioma"
                    name="idioma"
                    class="mt-1"
                    :value="user.idioma ?? ''"
                >
                    <option value="">
                        {{ $t('Automático (navegador)') }}
                    </option>
                    <option
                        v-for="idioma in idiomas"
                        :key="idioma"
                        :value="idioma"
                    >
                        {{ nomesDosIdiomas[idioma] ?? idioma }}
                    </option>
                </SelecaoNativa>
                <InputError class="mt-2" :message="errors.idioma" />
            </div>

            <div class="grid gap-2">
                <Label for="fuso_horario">{{ $t('Fuso horário') }}</Label>
                <SelecaoNativa
                    id="fuso_horario"
                    name="fuso_horario"
                    class="mt-1"
                    :value="user.fuso_horario ?? ''"
                >
                    <option value="">
                        {{
                            $t('Automático (detectado: :fuso)', {
                                fuso: fusoDoNavegador,
                            })
                        }}
                    </option>
                    <option
                        v-for="fuso in fusosHorarios"
                        :key="fuso"
                        :value="fuso"
                    >
                        {{ fuso }}
                    </option>
                </SelecaoNativa>
                <InputError class="mt-2" :message="errors.fuso_horario" />
            </div>

            <div class="flex items-center gap-4">
                <Button
                    :disabled="processing"
                    data-test="update-profile-button"
                    >{{ $t('Salvar') }}</Button
                >
            </div>
        </Form>
    </div>
</template>
