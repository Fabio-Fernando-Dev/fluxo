import { usePage } from '@inertiajs/vue3';

/**
 * Data e hora no idioma e no fuso efetivos da pessoa (D75).
 */
export function useFormatarDataHora(): (iso: string) => string {
    const page = usePage();

    return (iso: string): string =>
        new Intl.DateTimeFormat(page.props.idioma.replace('_', '-'), {
            dateStyle: 'short',
            timeStyle: 'short',
            timeZone: page.props.fusoHorario,
        }).format(new Date(iso));
}

/**
 * Data de entrega (só o dia, "AAAA-MM-DD", D31) no idioma da pessoa (D78).
 * Lida em UTC para o dia não mudar com o fuso.
 */
export function useFormatarDia(): (
    dia: string,
    estilo?: 'curta' | 'longa',
) => string {
    const page = usePage();

    return (dia: string, estilo: 'curta' | 'longa' = 'curta'): string =>
        new Intl.DateTimeFormat(page.props.idioma.replace('_', '-'), {
            day: 'numeric',
            month: estilo === 'curta' ? 'short' : 'long',
            year: estilo === 'curta' ? undefined : 'numeric',
            timeZone: 'UTC',
        }).format(new Date(`${dia}T00:00:00Z`));
}
