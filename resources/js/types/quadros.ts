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
    entrega: string | null;
    atrasado: boolean;
    temDescricao: boolean;
};

// O cartão aberto na janela (D52). O HTML da descrição vem pronto e seguro
// do servidor (D33).
export type DetalheDoCartao = {
    id: number;
    titulo: string;
    lista: string;
    descricao: string | null;
    descricaoHtml: string | null;
    entrega: string | null;
    atrasado: boolean;
    criador: string | null;
    criadoEm: string | null;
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
