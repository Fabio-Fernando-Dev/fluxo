<?php

namespace App\Enums;

/**
 * Permissões que o código verifica (D10, D21). A lista é fixa no código; a
 * tabela `permissoes` espelha estes valores. Permissão nova pede uma migration
 * que a grave (e, se for o caso, a ligue aos papéis padrão).
 */
enum Permissao: string
{
    case Comentar = 'comentar';
    case EditarCartoes = 'editar_cartoes';
    case AtribuirResponsaveis = 'atribuir_responsaveis';
    case GerenciarListas = 'gerenciar_listas';
    case GerenciarEtiquetas = 'gerenciar_etiquetas';
    case Arquivar = 'arquivar';
    case Excluir = 'excluir';
    case GerenciarMembros = 'gerenciar_membros';
    case GerenciarQuadro = 'gerenciar_quadro';

    /**
     * Descrição em pt-BR, também chave de tradução (D19).
     */
    public function rotulo(): string
    {
        return match ($this) {
            self::Comentar => 'Comentar',
            self::EditarCartoes => 'Criar, editar e mover cartões; marcar checklist',
            self::AtribuirResponsaveis => 'Atribuir responsáveis',
            self::GerenciarListas => 'Criar, renomear e reordenar listas',
            self::GerenciarEtiquetas => 'Gerenciar etiquetas',
            self::Arquivar => 'Arquivar e restaurar cartões e listas',
            self::Excluir => 'Excluir cartões e listas e restaurá-los da lixeira',
            self::GerenciarMembros => 'Adicionar/remover membros e mudar papéis',
            self::GerenciarQuadro => 'Renomear, arquivar e excluir o quadro',
        };
    }
}
