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
