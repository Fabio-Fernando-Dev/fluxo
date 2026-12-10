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

export type ResumoDoCartao = {
    id: number;
    titulo: string;
};

export type ListaDoQuadro = {
    id: number;
    nome: string;
    cartoes: ResumoDoCartao[];
};

// O que a pessoa pode fazer no quadro; quem decide de verdade é o back.
export type PodeNoQuadro = {
    gerenciarListas: boolean;
    editarCartoes: boolean;
    excluir: boolean;
};
