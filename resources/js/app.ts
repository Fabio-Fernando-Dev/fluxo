import { createInertiaApp, router } from '@inertiajs/vue3';
import {
    getActiveLanguage,
    i18nVue,
    loadLanguageAsync,
    trans,
} from 'laravel-vue-i18n';
import { initializeTheme } from '@/composables/useAppearance';
import AppLayout from '@/layouts/AppLayout.vue';
import AuthLayout from '@/layouts/AuthLayout.vue';
import SettingsLayout from '@/layouts/settings/Layout.vue';
import { initializeFlashToast } from '@/lib/flashToast';

const appName = import.meta.env.VITE_APP_NAME || 'Fluxo';

// Traduções carregadas junto com o bundle (eager) para a tela não piscar no
// idioma de reserva enquanto o arquivo do idioma é baixado.
const traducoes = import.meta.glob<{ default: Record<string, string> }>(
    '../../lang/*.json',
    { eager: true },
);

// O <html lang> vem do Laravel no formato "pt-BR"; os arquivos usam "pt_BR".
const idioma = document.documentElement.lang.replace('-', '_') || 'pt_BR';

void createInertiaApp({
    title: (title) => (title ? `${trans(title)} - ${appName}` : appName),
    layout: (name) => {
        switch (true) {
            case name === 'Welcome':
                return null;
            case name.startsWith('auth/'):
                return AuthLayout;
            case name.startsWith('settings/'):
                return [AppLayout, SettingsLayout];
            default:
                return AppLayout;
        }
    },
    withApp: (app) => {
        app.use(i18nVue, {
            lang: idioma,
            fallbackLang: 'pt_BR',
            resolve: (lang: string) =>
                traducoes[`../../lang/${lang}.json`]?.default ?? {},
        });

        app.directive('focus', {
            mounted: (el: HTMLElement, shouldFocus) => {
                if (shouldFocus.value !== false) {
                    el.focus();
                }
            },
        });
    },
    progress: {
        color: '#4B5563',
    },
});

// O idioma é decidido no servidor (perfil ou navegador). Se mudar, por exemplo
// ao salvar o perfil, a tela troca de idioma sem recarregar. "success" cobre os
// formulários (o Inertia não dispara "navigate" quando substitui a página) e
// "navigate" cobre voltar e avançar no navegador.
const acompanharIdioma = (novo: unknown): void => {
    if (typeof novo === 'string' && novo !== getActiveLanguage()) {
        void loadLanguageAsync(novo);
        document.documentElement.lang = novo.replace('_', '-');
    }
};

router.on('success', (event) =>
    acompanharIdioma(event.detail.page.props.idioma),
);
router.on('navigate', (event) =>
    acompanharIdioma(event.detail.page.props.idioma),
);

// Fuso do navegador, para o servidor saber o "hoje" de cada pessoa quando o
// perfil está em "Automático" (D75).
document.cookie = `fuso_horario=${encodeURIComponent(
    Intl.DateTimeFormat().resolvedOptions().timeZone,
)}; path=/; max-age=31536000; SameSite=Lax`;

// This will set light / dark mode on page load...
initializeTheme();

// This will listen for flash toast data from the server...
initializeFlashToast();
