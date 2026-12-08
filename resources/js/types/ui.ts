export type Appearance = 'light' | 'dark' | 'system';
export type ResolvedAppearance = 'light' | 'dark';

export type AppVariant = 'header' | 'sidebar';

// Convite ou link de senha recém-gerado: chega uma única vez, como flash.
export type LinkGerado = {
    tipo: 'convite' | 'redefinicao_senha';
    url: string;
    para: string | null;
    expiraEm: string;
};

export type FlashToast = {
    type: 'success' | 'info' | 'warning' | 'error';
    message: string;
};
