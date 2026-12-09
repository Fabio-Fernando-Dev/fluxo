export type Membro = {
    id: number;
    userId: number;
    nome: string;
    email: string;
    desativado: boolean;
    papelId: number;
    papel: string;
};

export type Papel = {
    id: number;
    nome: string;
};

export type Candidato = {
    id: number;
    nome: string;
    email: string;
};
