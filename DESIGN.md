# Fluxo — Documento de Design

Planejador de tarefas no estilo Trello.

- **Stack:** Laravel 13, Inertia 3 + Vue 3 (TypeScript), SQLite, Laravel Reverb, Docker Compose
- **Status:** em implementação: etapas 0 a 2 concluídas em 2026-12-08; próxima: etapa 3 (Convites e links de senha)
- **Processo:** primeiro o escopo final, depois o recorte do MVP
- **Última atualização:** 2026-12-08 (etapa 2 concluída: usuários e Administrador; Q87 resolvida)

---

## Decisões

| # | Tema | Decisão | Motivo |
|---|------|---------|--------|
| D0 | Documento de design | Este `DESIGN.md`, na raiz do projeto, atualizado ao fim de cada rodada | Mantém as decisões junto do código e serve de guia na implementação |
| D1 | Usuários | Vários usuários, com papéis de capacidades diferentes | Uso em equipe, com níveis de acesso |
| D2 | Front ↔ back | Inertia + Vue 3, a partir do starter kit oficial de Vue do Laravel | Sem camada de API nem gestão de token; autenticação pronta |
| D3 | Escopo final | Catálogo abaixo, com tempo real via Laravel Reverb (WebSockets) | Colaboração com mudanças visíveis na hora |
| D4 | Ordenação | Coluna inteira `posicao`. Ao soltar, o front envia só a **intenção** do movimento ("mover X para a lista L, logo depois de A"; ou "no início" se não houver A), nunca a ordem inteira. O back, em uma transação: lê a ordem atual do banco, insere X depois de A e renumera; se A não estiver mais em L, coloca X no fim. Em seguida transmite a nova ordem a todos via Reverb. Vale para cartões e para listas. Desfazer um movimento (D45) é um movimento de volta, com a mesma regra de recusa | Movimentos simultâneos de itens diferentes nunca se sobrescrevem (cada um é aplicado sobre o estado atual e o SQLite serializa as escritas); dois movimentos do mesmo item: vale o último. Revisado na rodada 11 (antes, o front enviava a ordem inteira, e um cliente desatualizado podia desfazer o movimento de outro) |
| D5 | Arrastar e soltar | `vuedraggable` (SortableJS) | Drag and drop entre listas com suporte a toque daria muito código à mão |
| D6 | Estilo | Tailwind | Já vem no starter kit |
| D7 | Escopo dos papéis | Papéis atribuídos por quadro: a mesma pessoa pode ter papéis diferentes em quadros diferentes | Flexibilidade, no modelo do Trello |
| D8 | Organizações | Uma organização por instalação (sem multi-tenant) | Combina com SQLite; não há dados de empresas diferentes para isolar |
| D9 | Entrada no sistema | Sem cadastro público; o administrador convida por link | Controle sobre quem acessa |
| D10 | Papéis configuráveis | Papéis podem ser criados e ter suas permissões definidas. Adicionar membros é uma dessas permissões. O sistema já vem com quatro papéis padrão (Gerente, Supervisor, Usuário, Leitor) | Cada equipe ajusta os papéis à sua realidade |
| D11 | Idiomas | pt-BR (padrão), inglês e espanhol no lançamento | — |
| D12 | Mecanismo de tradução | Arquivos de tradução do Laravel compartilhados com o Vue via `laravel-vue-i18n` (v2.9.0, set/2026, mantido); idioma no perfil do usuário, com o do navegador como padrão | Uma única fonte de traduções para back e front |
| D13 | Administrador global | Existe um único Administrador global, que não pode ser removido do cargo. Poderes em D27, criação e troca em D28 | — |
| D14 | Convites | O administrador gera o link no sistema e envia pelo canal que quiser. Uso único, expira em 48 h, revogável. Conta criada pelo convite precisa de aprovação (D64) | E-mail está fora do escopo |
| D15 | Transmissão em tempo real | `ShouldBroadcastNow`: envio síncrono, sem fila nem worker; só o Reverb roda à parte. Eventos "magros" (D68) | Menos processos para manter |
| D16 | Escala | Até ~50 usuários simultâneos; SQLite em modo WAL | Volume em que o SQLite dá conta; acima disso, rever o banco |
| D17 | Acesso | **Pela internet**, para atender quem trabalha de casa (substitui "rede local") | Equipe com trabalhadores em home office |
| D18 | Starter kit | Manter TypeScript, shadcn-vue, Wayfinder e 2FA. Desligar cadastro público, verificação de e-mail e "esqueci minha senha". Não usar teams | Coerente com D8, D9 e D25 |
| D19 | Formato das traduções | Um JSON plano por idioma (`lang/pt_BR.json`, `lang/en.json`, `lang/es.json`), com o **texto em pt-BR como chave**; `pt_BR` é o idioma de origem e de reserva (texto faltando aparece em pt-BR). Revisado na rodada 15 (antes: chave em inglês) | Formato nativo do Laravel, aceito por Weblate, Crowdin etc.; coerente com o código em pt-BR (D82) |
| D20 | Catálogo de papéis | Único para a organização; cada quadro só escolhe qual papel dar a cada membro | Um papel significa a mesma coisa em todos os quadros |
| D21 | Papéis × permissões | O Administrador cria, renomeia, exclui e muda as permissões de qualquer papel (inclusive os padrão). A lista de permissões é fixa no código e cresce com novas versões | Uma permissão só tem efeito se o código a verificar |
| D22 | Proteção contra quadro sem gestor | O sistema bloqueia remover ou rebaixar o último membro com a permissão "adicionar/remover membros". Para tirar essa última pessoa, o quadro precisa ser excluído. Papel em uso não pode ser excluído sem reatribuir os membros | Nenhum quadro fica sem gestão |
| D23 | Execução | Docker Compose (app, Reverb, agendador), a partir da fase seguinte ao MVP (o MVP roda em localhost, D73) | Mesma configuração em qualquer servidor |
| D24 | Backup | Cópia diária automática do arquivo SQLite (`VACUUM INTO`, via agendador do Laravel), mantendo os últimos 14 dias. Na VPS, também snapshots do provedor (D44) | — |
| D25 | Recuperação de senha | Sem e-mail: o administrador gera um link de redefinição (uso único, expira em 4 h). Regras de segurança em D65 | E-mail está fora do escopo |
| D26 | Implementação de papéis | Código próprio, com o esquema de tabelas inspirado no `spatie/laravel-permission`: `permissoes`, `papeis`, `papel_permissao`, e `papel_id` em `quadro_membros`. Checagem via Policies do Laravel | Estrutura conhecida e testada, sem adaptar o modelo "teams" do pacote |
| D27 | Poderes do Administrador | Convida e desativa usuários, gera links de senha, edita papéis, vê todos os quadros e age em qualquer um como Gerente, mesmo sem ser membro | Resolve quadros cujo último gestor foi desativado |
| D28 | Criação e troca do Administrador | Criado na instalação por comando (`php artisan fluxo:instalar`). Não pode ser desativado nem rebaixado pela interface. Troca só por comando no servidor (`php artisan fluxo:transferir-admin`) | O cargo nunca fica vago |
| D29 | MVP | Entram: autenticação (D72), papéis e permissões (D70), idiomas, quadros/listas/cartões, ordenação (arrastar e soltar), Markdown, datas de entrega, backup, eventos de domínio (D71). Roda só em localhost (D73). Todo o resto fica para depois; ordem das fases a definir (Q74) | Decisão do usuário |
| D30 | Visibilidade dos quadros | Só os membros do quadro e o Administrador; quem não é membro nem sabe que o quadro existe | Privacidade entre equipes |
| D31 | Data de entrega | Só data, sem hora; "atrasado" = data anterior a hoje | Evita problemas de fuso horário |
| D32 | Arquivar × excluir | Arquivar marca `arquivado_em` (some da tela, pode voltar quando quiser). Excluir manda para a **lixeira**, onde o item fica 7 dias antes de ser apagado de vez. Detalhes em D39 | Proteção contra exclusão por engano |
| D33 | Markdown | Renderizado no servidor com `Str::markdown()` (já vem no Laravel), bloqueando HTML e links `javascript:` | Seguro e sem dependência nova |
| D34 | Histórico de atividade | Leitura da tabela `eventos_dominio` (D71), que substituiu a `activities` prevista inicialmente | Simples; sem pacote extra; sem dado duplicado |
| D35 | Usuário desativado | Perde o acesso na hora (como, em D67). Continua aparecendo como autor, responsável e no histórico, marcado como "desativado". Não sai automaticamente dos quadros | Preserva o registro do trabalho feito |
| D36 | Convites genéricos | O link não é ligado a um e-mail: quem abre preenche nome, e-mail e senha. A segurança vem da aprovação manual (D64). Convites e links de senha ficam na tabela `links_acesso` | Simples para o administrador |
| D37 | Modelo de dados | Tabelas abaixo | — |
| D38 | Testes | Pest. Testes de funcionalidade no back para: toda regra de permissão (cada permissão × papel); o Administrador sem ser membro em cada ação (D69); as regras de negócio D22, D61, D62 e D63, inclusive barrando o Administrador; desativação (D67). Sem testes de front no MVP | Permissões e regras de integridade são o ponto mais sensível do sistema |
| D39 | Lixeira | Vão para a lixeira quadros, listas e cartões. Excluir uma lista leva os cartões junto, e restaurar traz todos de volta. Cada quadro tem sua lixeira, vista por quem tem a permissão de excluir; quadros excluídos aparecem na lixeira do Administrador. Tarefa diária apaga de vez o que passou de 7 dias (`Prunable`); sem "esvaziar" manual. Itens menores (comentários, itens de checklist, etiquetas) não vão para a lixeira, mas a exclusão deles pode ser desfeita com Ctrl+Z (D45, D46) | Proteção contra exclusão por engano |
| D40 | Ambientes | **Teste:** servidor próprio publicado via Cloudflare Tunnel. **Produção:** VPS na nuvem. Mesmo Docker Compose nos dois | Testar sem custo; produção confiável para quem trabalha de casa |
| D42 | Servidor web | Imagem FrankenPHP (Caddy com PHP embutido): serve o app e repassa os WebSockets ao Reverb. No teste, o HTTPS fica com a Cloudflare; na VPS, o FrankenPHP obtém e renova o certificado sozinho | Um container no lugar de Nginx + PHP-FPM; certificado automático |
| D43 | 2FA | Obrigatório para o Administrador; opcional para os demais | O Administrador tem acesso a tudo |
| D44 | Backup fora do servidor | Na VPS, snapshots automáticos do provedor, além das cópias diárias locais (D24) | Os backups não se perdem junto com o servidor |
| D45 | Desfazer (Ctrl+Z) | Desfaz as últimas ações da própria pessoa, até 20: exclusões, movimentos e edições. Sem aviso na tela após cada ação. Dentro de um campo de texto, vale o Ctrl+Z do navegador. Se outra pessoa mexeu no item depois, o desfazer é recusado | Recuperar erros sem atrapalhar o trabalho dos outros |
| D46 | Desfazer de itens menores | Itens menores (comentários, itens de checklist, etiquetas) ganham `excluido_em`, sem aparecer na lixeira; desfazer limpa a marca. A tarefa diária apaga de vez os que passaram de 24 h | Desfazer sem recriar o item (mantém ids e referências) |
| D47 | Domínio de teste | Um domínio de propriedade do usuário, com um subdomínio para o ambiente de teste. Configuração em D49 | — |
| D48 | Dados do teste | Descartáveis; a produção começa do zero com `fluxo:instalar` | — |
| D49 | Configuração do domínio de teste | DNS do domínio de teste gerenciado pela Cloudflare (plano gratuito), com o ambiente de teste publicado num subdomínio via túnel. Antes de trocar os servidores DNS, conferir se o domínio recebe e-mail e levar esses registros para a Cloudflare | Túnel com endereço fixo exige DNS na Cloudflare |
| D50 | Desfazer recusado | Mostra uma mensagem curta, só nesse caso | Sem ela, o Ctrl+Z parece não funcionar |
| D51 | Segurança na internet | Login: até 5 tentativas por minuto por e-mail + IP. Sessão expira após 2 h sem uso, com "lembrar de mim" por 30 dias. Cabeçalhos de segurança (HSTS, bloqueio de iframes de outros sites, `nosniff`) no FrankenPHP. Atualizações de segurança automáticas na VPS; imagens Docker e dependências revisadas mensalmente. Tokens de links guardados só como hash | Sistema exposto na internet |
| D52 | Telas e navegação | Tabela abaixo | — |
| D53 | Celular | Interface responsiva no navegador: quadro rola na horizontal, arrastar e soltar por toque. Sem app | App nativo fora do escopo |
| D54 | Busca | Procura no título e na descrição dos cartões de todos os quadros dos quais a pessoa é membro (o Administrador, em todos). Filtros por etiqueta, responsável e data ficam dentro de cada quadro | — |
| D55 | Responsáveis | Um cartão pode ter vários responsáveis (`cartao_responsavel`) | — |
| D56 | Retenção do histórico | Para sempre | Volume pequeno (D16) |
| D57 | Tema padrão | Segue o tema do sistema operacional (claro ou escuro); a pessoa pode trocar no perfil | — |
| D58 | Itens arquivados | Quadro arquivado some do início de todos os membros e fica acessível, só para leitura, em "Quadros arquivados"; quem tem a permissão pode desarquivar. Dentro de cada quadro, uma seção "Arquivados" lista os cartões e as listas arquivados, com opção de restaurar | Arquivado sai da frente, mas é fácil de achar |
| D60 | Quadro do cartão | `cartoes` não guarda `quadro_id`: o quadro é obtido pela lista (`cartoes → listas → quadros`) | Dado repetido permitiria um cartão apontar para um quadro e estar em uma lista de outro, abrindo brecha de permissão. A junção extra é irrelevante no volume esperado (D16) |
| D61 | Etiquetas de outro quadro | Validação na aplicação: um cartão só aceita etiquetas do próprio quadro. Coberto por teste | Travar no banco exigiria repetir `quadro_id` (contra D60) |
| D62 | Responsáveis e membros | Só membros do quadro podem ser responsáveis (validação na aplicação). Remover alguém do quadro o retira dos cartões daquele quadro, com registro no histórico. Usuário desativado continua como responsável, marcado como "desativado" (D35) | Nenhum cartão com responsável sem acesso ao quadro |
| D63 | Mover cartão para outro quadro | Fora do escopo: movimentos só entre listas do mesmo quadro; o back recusa lista de outro quadro | Evita decidir o destino de etiquetas, responsáveis e histórico |
| D64 | Segurança dos convites | Convite expira em 48 h. O Administrador vê a lista de convites em aberto e pode revogar qualquer um. A conta criada pelo convite nasce **pendente** e só funciona depois que o Administrador aprova | Um link vazado não basta para entrar no sistema |
| D65 | Segurança da redefinição de senha | Link expira em 4 h; gerar um novo invalida o anterior; após a troca, todas as sessões da conta são encerradas; a redefinição não desliga o 2FA; cada redefinição fica registrada (quando e qual Administrador gerou) | Um link vazado sozinho não dá acesso a contas com 2FA, e o uso fica rastreável |
| D66 | Conta pendente | Quem tem conta pendente faz login e vê só uma tela de "aguardando aprovação". O Administrador vê um contador de contas pendentes no menu de administração. Recusar apaga a conta pendente; conta pendente há mais de 7 dias é apagada automaticamente pela tarefa diária | Fluxo claro para os dois lados, sem contas esquecidas |
| D67 | Desativação de conta | Middleware recusa todo pedido de conta desativada (cobre sessão e "lembrar de mim"); as sessões da pessoa são apagadas do banco; o token do "lembrar de mim" é trocado; links de redefinição de senha em aberto são revogados. Sem API nem tokens de API (D2), não há outro caminho de acesso | Garante o "imediatamente" da D35 |
| D68 | Eventos de tempo real "magros" | O evento transmitido só identifica o que mudou (ex.: "cartão 123 do quadro 7 mudou"), sem conteúdo; a tela busca os dados por requisição normal, que passa pelas permissões. Além disso, o servidor tenta derrubar as conexões WebSocket de quem foi desativado ou removido do quadro (suporte do Reverb a confirmar) | Uma conexão aberta antes de uma desativação ou remoção do quadro não recebe nada útil |
| D69 | Administrador nas checagens | `Gate::before` libera o Administrador em todas as checagens de permissão, sem depender de ser membro. Regras de negócio (D22, D61, D62, D63) ficam fora das Policies e valem também para ele | Um ponto central em vez de repetir em cada Policy, sem deixar o Administrador quebrar regras de integridade |
| D70 | Papéis no MVP | Os quatro papéis padrão gravados no banco, com toda a checagem de permissões funcionando. A tela de criar e editar papéis fica para uma fase seguinte | Permissões completas desde o início; o editor é só interface |
| D71 | Eventos de domínio | Desde o MVP. Cada ação é uma classe própria (ex.: `MoverCartao`); controllers não alteram dados diretamente. A ação grava um evento (ex.: `CartaoMovido`) com autor, quadro, item, dados antes e depois, e momento, na tabela `eventos_dominio`, **na mesma transação** da mudança. A tabela só recebe inserções. Após a confirmação da transação, o evento é despachado aos ouvintes do Laravel (no MVP, nenhum). Não é event sourcing: o estado fica nas tabelas normais. `eventos_dominio` substitui `activities` (D34): o histórico vira leitura dos eventos; tempo real (D68) e desfazer (D45) também se apoiam neles | Pedido do usuário; evita retrabalho nas fases de histórico, tempo real e desfazer |
| D72 | Autenticação no MVP | Login; Administrador criado por `fluxo:instalar`; convites com aprovação (D64, D66); links de senha (D65); 2FA, obrigatório para o Administrador (D43); desativação (D67); perfil com escolha de idioma | Tudo o que já foi decidido sobre acesso |
| D73 | Ambiente do MVP | Só localhost (ambiente de desenvolvimento, com os comandos do starter kit). Docker Compose, túnel da Cloudflare e Reverb ficam para depois | Decisão do usuário |
| D75 | Fuso horário | Tudo gravado em UTC e exibido no fuso de cada pessoa (detectado do navegador, ajustável no perfil). "Atrasado" (D31) usa o "hoje" do fuso de quem vê. Backup diário às 3 h, horário de Brasília | Equipe pode estar em fusos diferentes |
| D76 | Limites dos campos | Nome de quadro e de lista: até 100 caracteres. Título de cartão: até 255. Descrição: até 20.000. Obrigatórios: nome/título | — |
| D77 | Markdown aceito | GitHub Flavored Markdown (padrão do `Str::markdown()`): negrito, itálico, listas, links, código, tabelas, tachado. Sem HTML e sem imagens | Anexos fora do escopo; segurança (D33) |
| D78 | Datas e números por idioma | Formatados pelo navegador (`Intl`) conforme o idioma escolhido. Sem biblioteca extra | — |
| D79 | Edição do cartão | Salvamento automático ao sair de cada campo, sem botão "Salvar". Cada campo salvo gera um evento de domínio (D71) | Menos cliques; histórico granular |
| D80 | Etapas do MVP | Aprovadas na ordem da seção "Plano de desenvolvimento do MVP" | — |
| D81 | Versionamento | Repositório git criado na etapa 0; pelo menos um commit ao fim de cada etapa; sem repositório remoto por enquanto | — |
| D82 | Idioma do código | Código, nomes de tabelas, commits e comentários em pt-BR | Decisão do usuário |
| D83 | Exceções e convenções do pt-BR | Ficam em inglês só os nomes impostos pelo framework e pacotes: `id`, `created_at`, `updated_at`, `password`, `remember_token`, colunas do Fortify, tabelas `users`/`sessions`/`cache`, model `User`, métodos do Laravel (`handle`, `boot`, `rules`...). O resto em pt-BR, sem acentos nem cedilha nos identificadores. Pluralizador do Laravel em português | Evita problemas de ferramentas com acentos; respeita o que o framework espera |
| D84 | Chaves das traduções | Texto em pt-BR como chave (ver D19) | Coerente com D82 |
| D85 | Nomes do modelo de dados | Conforme D37. Ações e eventos também em pt-BR (ex.: ação `MoverCartao` gera o evento `CartaoMovido`); comandos `fluxo:instalar` e `fluxo:transferir-admin` | — |
| D91 | Exportar e importar quadros em JSON | Um quadro por arquivo (nome, listas e cartões, com a marca de arquivado), num formato com nome e versão (`"formato": "fluxo", "versao": 1`). Ficam de fora membros, autores, ids, lixeira e histórico. Qualquer membro exporta; qualquer usuário ativo importa e vira Gerente. Importar **sempre cria um quadro novo**, numa transação, com um único evento `QuadroImportado`. Exportar a instalação inteira fica com o backup (D24); importar do Trello fica para depois | Levar quadros entre instalações e guardar cópias de um quadro sem expor dados pessoais nem arriscar dados existentes |

### D3: catálogo de funcionalidades (escopo final)

| Grupo | Funcionalidade | Escopo final |
|-------|----------------|--------------|
| Núcleo | Quadros, listas e cartões (criar, editar, excluir) | ✅ |
| Núcleo | Arrastar e soltar cartões entre listas e reordenar listas | ✅ |
| Cartão | Descrição em Markdown | ✅ |
| Cartão | Data de entrega com destaque para atrasados | ✅ |
| Cartão | Etiquetas coloridas por quadro | ✅ |
| Cartão | Checklists com progresso | ✅ |
| Cartão | Anexos de arquivo | ❌ |
| Organização | Arquivar e restaurar cartões e listas | ✅ |
| Organização | Lixeira com retenção de 7 dias (D32) | ✅ |
| Organização | Busca e filtros (texto, etiqueta, data) | ✅ |
| Organização | Modelos de quadro | ❌ |
| Colaboração | Compartilhar quadro com membros e papéis | ✅ |
| Colaboração | Papéis personalizáveis (D10) | ✅ |
| Colaboração | Atribuir responsáveis a cartões | ✅ |
| Colaboração | Comentários em cartões | ✅ |
| Colaboração | Histórico de atividade do quadro | ✅ |
| Colaboração | Tempo real (WebSockets / Laravel Reverb) | ✅ |
| Colaboração | Notificações por e-mail | ❌ |
| Outros | Visão de calendário | ❌ |
| Outros | Tema escuro | ✅ |
| Outros | App mobile nativo / PWA offline | ❌ |
| Outros | Automações (regras do tipo "quando X, faça Y") | ❌ |

### D10: permissões e papéis padrão

Ver o quadro é implícito a qualquer membro.

| Permissão | Gerente | Supervisor | Usuário | Leitor |
|-----------|:-------:|:----------:|:-------:|:------:|
| Comentar | ✅ | ✅ | ✅ | ❌ |
| Criar, editar e mover cartões; marcar checklist | ✅ | ✅ | ✅ | ❌ |
| Atribuir responsáveis | ✅ | ✅ | ❌ | ❌ |
| Criar, renomear e reordenar listas | ✅ | ✅ | ❌ | ❌ |
| Gerenciar etiquetas | ✅ | ✅ | ❌ | ❌ |
| Arquivar e restaurar cartões e listas | ✅ | ✅ | ❌ | ❌ |
| Excluir cartões e listas (mandar para a lixeira) e restaurá-los da lixeira | ✅ | ❌ | ❌ | ❌ |
| Adicionar/remover membros e mudar papéis | ✅ | ❌ | ❌ | ❌ |
| Renomear, arquivar e excluir o quadro | ✅ | ❌ | ❌ | ❌ |

Qualquer usuário ativo pode criar quadros e recebe o papel Gerente no quadro que criou.

### D37: modelo de dados

Nomes em pt-BR, sem acentos (D82, D83). Tabelas do próprio Laravel (`sessions`, `cache`), colunas do Fortify para 2FA e `id`/`created_at`/`updated_at` ficam implícitas e em inglês.

| Tabela | Campos principais | Observações |
|--------|-------------------|-------------|
| `users` | `name`, `email`, `password`, `idioma`, `fuso_horario`, `eh_admin`, `aprovado_em`, `desativado_em` | Tabela e colunas base impostas pelo Laravel/Fortify. `eh_admin` verdadeiro em no máximo um usuário (D13). `aprovado_em` vazio = conta pendente (D64) |
| `links_acesso` | `tipo` (convite \| redefinicao_senha), `token_hash`, `user_id` (só redefinição), `criado_por`, `expira_em`, `usado_em`, `revogado_em` | Convites e links de senha (D14, D25, D36, D64, D65). Guarda só o hash do token |
| `permissoes` | `nome` | Preenchida a partir do enum do código (D21) |
| `papeis` | `nome` | Os quatro padrão vêm prontos (D10) |
| `papel_permissao` | `papel_id`, `permissao_id` | Esquema inspirado no spatie (D26) |
| `quadros` | `nome`, `criado_por`, `arquivado_em`, `excluido_em` | |
| `quadro_membros` | `quadro_id`, `user_id`, `papel_id` | Um papel por pessoa por quadro |
| `listas` | `quadro_id`, `nome`, `posicao`, `arquivado_em`, `excluido_em` | Model `Lista` |
| `cartoes` | `lista_id`, `titulo`, `descricao`, `data_entrega`, `posicao`, `criado_por`, `arquivado_em`, `excluido_em` | O quadro vem pela lista (D60) |
| `etiquetas` | `quadro_id`, `nome`, `cor`, `excluido_em` | `excluido_em` só para desfazer (D46) |
| `cartao_etiqueta` | `cartao_id`, `etiqueta_id` | Só etiquetas do quadro do cartão (D61) |
| `checklists` | `cartao_id`, `titulo`, `posicao`, `excluido_em` | `excluido_em` só para desfazer (D46) |
| `checklist_itens` | `checklist_id`, `texto`, `concluido`, `posicao`, `excluido_em` | `excluido_em` só para desfazer (D46) |
| `cartao_responsavel` | `cartao_id`, `user_id` | Responsáveis; só membros do quadro (D62) |
| `comentarios` | `cartao_id`, `user_id`, `corpo`, `excluido_em` | `excluido_em` só para desfazer (D46) |
| `eventos_dominio` | `tipo`, `quadro_id`, `user_id`, `alvo_tipo`, `alvo_id`, `antes` (JSON), `depois` (JSON), `created_at` | Eventos de domínio (D71). Só inserções |

`excluido_em` marca itens na lixeira (D32) e exige `const DELETED_AT = 'excluido_em'` nos models com SoftDeletes. A exclusão definitiva apaga em cascata tudo o que pertence ao item. O pluralizador do Laravel usa português (`Pluralizer::useLanguage('portuguese')`).

### D52: telas e navegação

| Tela | Conteúdo | Quem vê |
|------|----------|---------|
| Login | E-mail, senha, código 2FA quando ativado | Todos |
| Aceitar convite | Nome, e-mail, senha | Quem tem o link |
| Aguardando aprovação | Aviso de que a conta ainda não foi aprovada | Conta pendente |
| Redefinir senha | Nova senha | Quem tem o link |
| Início | Quadros dos quais a pessoa é membro; botão "novo quadro"; seção "Quadros arquivados" | Usuários |
| Quadro | Listas e cartões; barra com filtros, membros e menu do quadro | Membros |
| Cartão | Janela sobre o quadro, com endereço próprio (dá para mandar o link de um cartão) | Membros |
| Membros do quadro | Painel lateral: adicionar, remover, mudar papel | Quem tem a permissão |
| Arquivados do quadro | Cartões e listas arquivados, com "restaurar" | Membros veem; restaurar exige a permissão |
| Lixeira do quadro | Itens excluídos, com "restaurar" | Quem tem a permissão |
| Perfil | Nome, senha, idioma, tema, 2FA | Cada usuário |
| Administração: usuários | Convidar, revogar convites, aprovar ou recusar contas pendentes, desativar, gerar link de senha | Administrador |
| Administração: papéis | Criar e editar papéis e permissões | Administrador |
| Administração: quadros | Todos os quadros, inclusive excluídos (lixeira global) | Administrador |

Barra superior fixa: logo (volta ao início), busca, menu do usuário; link "Administração" só para o Administrador.

---

## Plano de desenvolvimento do MVP

Cada etapa termina com algo que funciona e pode ser testado em localhost, com os testes passando. Uma etapa só começa depois que a anterior estiver pronta. Toda ação que altera dados usa a estrutura de eventos da etapa 1.

| # | Etapa | Entrega | Decisões cobertas | Pronto quando |
|---|-------|---------|-------------------|---------------|
| 0 ✅ | Fundação | Projeto criado com o starter kit de Vue (Laravel 13); SQLite em modo WAL; cadastro público, verificação de e-mail e "esqueci minha senha" desligados; Pest configurado; `laravel-vue-i18n` com `pt_BR.json`, `en.json`, `es.json`; datas gravadas em UTC; repositório git | D2, D6, D11, D12, D16, D18, D19, D73 | Login do kit funciona nos três idiomas; testes do kit passam |
| 1 ✅ | Eventos de domínio | Tabela `eventos_dominio`; classe base de ação (transação + gravação do evento + despacho após confirmação) | D71 | Teste prova que mudança e evento são gravados juntos, e que uma falha desfaz os dois |
| 2 ✅ | Usuários e Administrador | Colunas `eh_admin`, `aprovado_em`, `desativado_em`, `idioma`, `fuso_horario`; `fluxo:instalar` e `fluxo:transferir-admin`; 2FA obrigatório para o Administrador; middleware de conta ativa e aprovada; desativação completa; perfil com idioma e fuso; tela de administração de usuários | D13, D27, D28, D35, D43, D67, D72, D75 | Administrador criado por comando; usuário desativado perde o acesso na hora (testado) |
| 3 ✅ | Convites e links de senha | Tabela `links_acesso`; gerar e revogar convites (48 h); aceitar convite → conta pendente; tela "aguardando aprovação"; aprovar/recusar; contador de pendentes; limpeza de pendentes após 7 dias; links de redefinição (4 h) | D9, D14, D25, D36, D64, D65, D66 | Fluxo completo de convite e de redefinição testado, inclusive expiração, revogação e reuso |
| 4 ✅ | Quadros, membros e permissões | Tabelas `quadros`, `permissoes`, `papeis`, `papel_permissao`, `quadro_membros`; os quatro papéis padrão; Policies e `Gate::before` do Administrador; tela de início; criar quadro (criador vira Gerente); painel de membros; regra do último gestor | D7, D10, D20, D21, D22, D26, D30, D69, D70 | Matriz de permissões × papéis testada; Administrador sem ser membro testado; D22 testada |
| 5 ✅ | Listas e cartões | Tabelas `listas` e `cartoes`; criar, renomear e excluir listas e cartões; tela do quadro; limites dos campos | D3 (núcleo), D37, D60, D63, D76 | CRUD completo com permissões e eventos, testado |
| 6 ✅ | Ordenação | Arrastar e soltar com `vuedraggable`; ações de movimento por intenção para cartões e listas | D4, D5 | Movimentos simultâneos de itens diferentes não se sobrescrevem (testado); funciona por toque |
| 7 ✅ | Detalhe do cartão | Janela do cartão com endereço próprio; descrição em Markdown seguro; data de entrega com destaque de atraso; salvamento automático por campo; datas no formato do idioma | D31, D33, D52, D77, D78, D79 | Markdown malicioso é neutralizado (testado); atraso respeita o fuso de quem vê |
| 8 ✅ | Backup | Cópia diária às 3 h (Brasília) com `VACUUM INTO`, mantendo 14 dias | D24, D75 | Comando gera a cópia e apaga as antigas (testado) |
| 9 ✅ | Fechamento | Revisão das traduções em inglês e espanhol; revisão da interface no celular; guia de como rodar localmente | D11, D53 | Todos os testes passam; MVP navegável de ponta a ponta nos três idiomas |

---

## Perguntas em aberto

### Adiadas pelo usuário

- **Q74: ordem das fases depois do MVP.** Proposta registrada: (2) colaboração — tempo real, responsáveis, comentários, histórico; (3) proteção — arquivar, lixeira, desfazer; (4) cartão completo — etiquetas, checklists; (5) organização — busca e filtros, editor de papéis, tema escuro. Produção na VPS quando o teste estiver aprovado.

### Surgidas na etapa 0

- ~~**Q86: chaves de acesso (passkeys).**~~ Decidido na etapa 9: ficam como vieram do kit, traduzidas. Remover seria uma mudança maior, para uma fase própria, se um dia for preciso.
- ~~**Q87: "Excluir conta" no perfil.**~~ Resolvida na etapa 2: opção removida (D35).
- ~~**Q88: página inicial `/`.**~~ Resolvida na etapa 9: redireciona para o Início, ou para o login de quem não entrou. A página `Welcome` do kit foi removida.
- ~~**Q89: links do kit na barra lateral.**~~ Resolvida na etapa 9: removidos da barra lateral e do cabeçalho.
- ~~**Q90: formatação do `DESIGN.md`.**~~ Resolvida na etapa 9: o arquivo fica fora do formatador (`vite.config.ts`), para as tabelas não serem reformatadas.

### Notas de implementação (etapa 0)

- Troca de idioma provisória por `?lang=pt_BR|en|es`, só em ambiente local (middleware `DefinirIdioma`); a etapa 2 a substitui pelo idioma do perfil (D12). O idioma do front é definido no carregamento da página: trocar no perfil vai exigir `loadLanguageAsync` ou recarregar a página.
- Com o pluralizador em português, o Laravel deduziria a tabela `useres`; o model `User` fixa `$table = 'users'` (D83). Models novos com nome em pt-BR não precisam disso.
- SQLite: `journal_mode=wal`, `busy_timeout=5000`, `synchronous=normal` (configuráveis por `.env`).
- Usuário de teste local vem do seeder do kit (`php artisan db:seed`).

### Notas de implementação (etapa 1)

- Ações ficam em `app/Acoes/` e estendem `Acao`; eventos ficam em `app/Eventos/` e estendem `EventoDeDominio`. Cada ação tem um `executar(...)` próprio e, dentro dele, usa `$this->transacao()` e `$this->registrar(evento)`. Registrar fora de `transacao()` é recusado.
- O autor padrão é o usuário logado; `->como($usuario)` define outro, e `->peloSistema()` grava o evento sem autor (tarefas do agendador).
- Os eventos implementam `ShouldDispatchAfterCommit`: os ouvintes só os recebem depois da confirmação da transação, mesmo com ações dentro de ações.
- `eventos_dominio.quadro_id` não tem chave estrangeira, para o histórico sobreviver à exclusão definitiva do quadro (D39, D56). O model `EventoDominio` recusa alterações e exclusões.
- Toda chave estrangeira para `users` precisa de `constrained('users')` explícito: com o pluralizador em português, `constrained()` deduziria `useres`. A migration de `passkeys` do kit tinha esse problema em bancos novos; corrigida e coberta por teste (`PasskeysTest`).

### Notas de implementação (etapa 2)

- Decisões tomadas ao aprovar a etapa: existe **reativação** de conta (ação `ReativarUsuario`); o "Excluir conta" do kit foi **removido**; a troca provisória `?lang=` foi **removida**; fluxos internos do Fortify (login, ativar/desativar 2FA, confirmar senha) **não geram eventos de domínio**.
- `users.eh_admin` tem índice único parcial (`WHERE eh_admin = 1`): o banco recusa um segundo Administrador.
- Login (`Fortify::authenticateUsing`) recusa conta desativada, com mensagem (desde a etapa 3, a conta pendente entra e só vê a tela de espera). O middleware `GarantirContaAtiva` desconecta, no pedido seguinte, qualquer sessão de conta que deixou de valer (inclusive "lembrar de mim" e login por chave de acesso).
- `ExigirDoisFatoresDoAdmin`: sem 2FA, o Administrador só acessa a tela de segurança e as rotas do 2FA; com 2FA, não pode desativá-lo (o botão some e a rota responde 403).
- Desativar apaga as linhas da pessoa em `sessions` (driver de sessão `database`) e troca o `remember_token`. Desde a etapa 3, também revoga os links de redefinição em aberto (D67).
- Idioma: perfil → `Accept-Language` do navegador → `pt_BR`. Fuso: perfil → cookie `fuso_horario` gravado pelo front → `America/Sao_Paulo` (`App\Suporte\FusoHorario`). Os dois efetivos vão para o front nas props `idioma` e `fusoHorario`; trocar o idioma no perfil muda a tela na hora.
- Regras de negócio recusadas lançam `App\Excecoes\AcaoRecusada` (mensagem = chave de tradução); nas requisições web, viram um aviso de erro e voltam para a tela.
- Testes rodam com `Accept-Language: pt-BR` (`tests/TestCase.php`), porque o cliente de testes manda inglês por padrão.
- A tela "aguardando aprovação" (D66) veio na etapa 3.

### Notas de implementação (etapa 3)

- Decisões tomadas ao aprovar a etapa: o link aparece **uma única vez** (o banco guarda só o hash SHA-256 do token); quem aceita o convite **já entra** e cai na tela de espera; **não há link de senha** para conta desativada ou pendente; a conta pendente **pode entrar**, mas só vê a tela de espera.
- Tabela `links_acesso` única para os dois tipos (`TipoLinkAcesso`: `convite` 48 h, `redefinicao_senha` 4 h), com `usado_em` e `revogado_em`. Um link novo de senha revoga os anteriores da mesma conta.
- O link completo vai ao front como dado de flash do Inertia (`linkGerado`): some ao recarregar e não fica no histórico do navegador. O modal da administração avisa que ele não aparece de novo.
- Link vencido, usado, revogado, inexistente ou do tipo errado dá sempre a mesma tela "link inválido ou expirado" (HTTP 404). Os envios (`POST`) têm limite de 6 por minuto.
- Aceitar o convite e redefinir a senha releem o link com trava (`lockForUpdate`), para dois envios simultâneos não usarem o mesmo link. O e-mail do convite é gravado em minúsculas.
- `GarantirContaAtiva`: conta desativada é desconectada; conta pendente fica conectada, mas só acessa `aguardando-aprovacao` e `logout` (pedidos JSON recebem 403).
- Redefinir a senha encerra as sessões e o "lembrar de mim" (`User::encerrarSessoes()`, também usado ao desativar), e mantém o 2FA. O evento `SenhaRedefinida` não guarda a senha.
- Recusar apaga a conta pendente; o evento `ContaRecusada` guarda nome e e-mail em `antes`. `fluxo:limpar-pendentes` faz o mesmo, sem autor, com contas pendentes há mais de 7 dias; roda todo dia às 3h30 (Brasília) pelo agendador. Em desenvolvimento, use `php artisan schedule:work`; em produção, o cron chama `schedule:run` a cada minuto.
- Ao apagar a conta, a linha do convite usado por ela também some (`links_acesso.user_id` com `cascadeOnDelete`); os eventos continuam.
- Contador de contas pendentes ao lado de "Administração" no menu (prop compartilhada `contasPendentes`, calculada só para o Administrador).

### Notas de implementação (etapa 4)

- Decisões tomadas ao aprovar a etapa: o quadro pode ser **criado e renomeado**; **arquivar e excluir** quadros ficam para a fase de proteção (lixeira, Q74), embora as colunas `arquivado_em` e `excluido_em` já existam. Até lá, não há como tirar o último Gerente de um quadro. O Início foi para **`/inicio`** (rota `inicio`, também o destino depois do login). A tela **"Administração: quadros"** fica para uma etapa futura; por ora, o Administrador abre qualquer quadro pelo endereço e, no Início, vê só os quadros dos quais é membro. **Não há "sair do quadro"** por conta própria.
- Permissões: enum `App\Enums\Permissao` (9 casos, nomes em `snake_case`). A migration grava as permissões e os quatro papéis padrão com valores escritos nela, sem ler o enum, para uma migration antiga não mudar de efeito; permissão nova pede migration nova. Um teste confere que o banco e o enum têm as mesmas permissões, e outro reescreve a tabela da D10 e compara com cada papel.
- Os nomes dos papéis padrão (Gerente, Supervisor, Usuário, Leitor) ficam em pt-BR no banco e são traduzidos na tela, como chave de tradução.
- `QuadroPolicy`: `view` (qualquer membro), `permissao` (genérica: `$usuario->can('permissao', [$quadro, Permissao::X])`), `update` e `gerenciarMembros`. Quem não é membro recebe **404** em tudo (D30); membro sem a permissão recebe 403. `Gate::before` no `AppServiceProvider` libera o Administrador (D69).
- Regra do último gestor (D22) em `App\Acoes\RegraDoUltimoGestor`, chamada por `AlterarPapelDoMembro` e `RemoverMembro`; vale para quem tiver a permissão `gerenciar_membros` em qualquer papel, inclusive papéis criados no futuro, e barra também o Administrador. Papel em uso não pode ser apagado (`restrictOnDelete` em `quadro_membros.papel_id`).
- A tela do quadro recebe `permissoes` (o que a pessoa pode fazer ali) para mostrar ou esconder controles; quem decide é sempre o back.
- Rotas de membros usam `scopeBindings()`: um membro de outro quadro dá 404.
- Membro desativado continua no quadro, marcado como "desativado". Ao remover alguém, a retirada dos cartões do quadro (D62) fica para a etapa dos responsáveis.
- `ConfirmarAcao.vue` saiu de `components/admin/` para `components/`, para ser usado também no painel de membros.

### Notas de implementação (etapa 5)

- Decisões tomadas ao aprovar a etapa: **excluir esconde**, mas ainda não há tela de lixeira nem limpeza após 7 dias (fase de proteção, D39, Q74); **itens novos entram no fim**, com `posicao` sequencial, e reordenar fica para a etapa 6; o cartão **não abre janela** ainda (etapa 7), só edita o título; **arquivar** listas e cartões fica para depois, com as colunas já criadas.
- Tabelas `listas` e `cartoes` conforme D37; `cartoes.descricao` e `cartoes.data_entrega` já existem, sem tela até a etapa 7. Models `Lista` e `Cartao` com `SoftDeletes` em `excluido_em`.
- Excluir uma lista marca só a lista: os cartões somem junto porque o Laravel tira da junção as listas excluídas, e voltam juntos quando ela for restaurada (D39). `Quadro::cartoes()` (pela lista, D60) também ignora listas excluídas.
- A posição nova é o maior valor da lista ou do quadro, **contando os excluídos**, mais um: restaurar um item não repete posição.
- Permissões: criar e renomear lista pedem `gerenciar_listas`; criar e renomear cartão, `editar_cartoes`; excluir lista ou cartão, `excluir`.
- Rotas aninhadas no quadro com `scopeBindings()`: lista ou cartão de outro quadro, ou de lista excluída, dá 404 (D63).
- Interface: os campos de "adicionar lista" e "adicionar cartão" são recriados depois de cada envio (o `reset-on-success` do Inertia não limpa o `Input` do kit, que guarda o valor internamente), para criar vários itens seguidos. Ao escolher "Renomear lista" no menu, o foco vai para o campo depois que o menu fecha.
- Traduções: `python3 scripts/traducoes.py` confere as chaves usadas no código e regrava `lang/*.json`; com um JSON de novidades como argumento, inclui ou apaga chaves (uso no início do arquivo). Ele parte dos próprios arquivos de `lang/`; a versão anterior ficava numa pasta temporária e se perdeu.

### Notas de implementação (etapa 6)

- Decisões tomadas ao aprovar a etapa: **ainda sem tempo real** (a transmissão via Reverb da D4 fica para a fase de colaboração, Q74; por ora a ordem nova aparece ao recarregar ou na próxima ação); a renumeração considera **só os itens visíveis** (excluídos ficam de fora e, restaurados, voltam ao fim); **mover pelo teclado** fica para depois.
- `vuedraggable` 4.1 (com `sortablejs`). Não recebe atualização desde 2021, mas funciona com o Vue 3.5 do projeto.
- Ações `MoverCartao` e `MoverLista` sobre o encaixe de `App\Acoes\Ordem` (D4): leem a ordem atual dentro da transação, encaixam o item depois da referência (ou no início) e renumeram 1, 2, 3…; referência que não está mais ali manda o item para o fim. Mover para o mesmo lugar não grava evento. Eventos `CartaoMovido` (lista e posição antes e depois) e `ListaMovida`.
- Rotas `PATCH quadros/{quadro}/cartoes/{cartao}/mover` (`lista_id`, `depois_de`), com `editar_cartoes`, e `PATCH quadros/{quadro}/listas/{lista}/mover` (`depois_de`), com `gerenciar_listas`. Lista de destino de outro quadro ou excluída dá 404 (D63); a ação também recusa a troca de quadro.
- Front: a página guarda uma cópia local das listas, que o arrastar altera na hora; a resposta do servidor substitui a cópia pela ordem salva (inclusive quando ele recusa). Listas se arrastam pelo título; cartões, pelo corpo, exceto campos e botões e o cartão em edição. Sem a permissão, o arrastar fica desligado.
- Toque: `delay` de 200 ms só no toque (`delayOnTouchOnly`), para a rolagem não virar arraste. **Ainda não testado com o dedo num aparelho real**: o navegador de teste simula a tela de celular, mas envia mouse. Fica para a revisão de celular da etapa 9.
- Teste no navegador: um erro só aparecia na tela (o `structuredClone` não copia os objetos reativos do Vue e a página do quadro ficava em branco); trocado por uma cópia simples. Os testes Pest não renderizam o front, então não o pegaram.

### Notas de implementação (etapa 7)

- Decisões tomadas ao aprovar a etapa: imagens no Markdown viram só o texto alternativo; links abrem em outra aba com `rel="nofollow noopener noreferrer"`; editor de texto simples, sem barra nem pré-visualização; responsáveis, etiquetas, comentários, checklist, arquivar e histórico ficam fora (D29); o atraso é calculado no servidor, no fuso de quem vê.
- Rota `GET quadros/{quadro}/cartoes/{cartao}` (`quadros.cartoes.show`): a mesma página do quadro com a prop `cartao` preenchida, e a janela por cima. Fechar volta para `quadros.show`. Cartão de outro quadro, excluído ou de lista excluída dá 404.
- Ações `AlterarDescricaoDoCartao` (texto vazio limpa) e `AlterarDataDeEntregaDoCartao`, com os eventos `DescricaoDoCartaoAlterada` e `DataDeEntregaDoCartaoAlterada`; o título reusa `RenomearCartao`. Rotas `PATCH …/cartoes/{cartao}/descricao` e `…/entrega`, com `editar_cartoes`. Salvar sem mudar não grava evento.
- Data de entrega: formato `AAAA-MM-DD`, só anos de 2000 a 2099. O campo de data salva ao sair dele (D79), não a cada mudança: no teste no navegador, digitar o ano dígito a dígito gravava 0002, 0020, 0202 e 2026, um evento para cada.
- `App\Suporte\Markdown::paraHtml()`: `Str::markdown()` com `html_input = escape`, `allow_unsafe_links = false`, a extensão de links externos e um renderizador que troca imagens pelo texto alternativo. HTML digitado aparece como texto; link bloqueado vira `<a>` sem endereço, mostrado como texto comum.
- `Cartao::estaAtrasado($fuso)`: data de entrega anterior a hoje no fuso efetivo de quem vê (`FusoHorario::da`, D75). Vence hoje não é atraso. No quadro, o cartão mostra a data (vermelha se atrasada) e um ícone quando tem descrição.
- Front: `JanelaCartao.vue` sobre o `Dialog` do kit. Ao abrir, o foco vai para o botão de fechar, para nada ser editado sem querer; Esc dentro de um campo só sai dele (e salva), fora dele fecha a janela. Os salvamentos usam `async` do Inertia para não serem cancelados ao fechar a janela logo em seguida. Datas formatadas com `useFormatarDia` e `useFormatarDataHora` (`resources/js/lib/datas.ts`, D78).

### Notas de implementação (etapa 8)

- Decisões tomadas ao aprovar a etapa: os 14 dias contam pela **data no nome** do arquivo (não pela data de modificação); várias cópias no mesmo dia ficam todas; sem compactação; sem comando de restaurar; snapshots fora do servidor (D44) só na VPS, fora do MVP local.
- Comando `fluxo:backup`: `VACUUM INTO` para `storage/app/backups/fluxo-AAAA-MM-DD-HHMMSS.sqlite` (data e hora em UTC), conferência com `PRAGMA integrity_check` (cópia com problema é apagada e o comando falha) e limpeza das cópias com data anterior a hoje menos 14 dias. Arquivos fora desse padrão de nome não são tocados. Recusa banco que não seja SQLite em arquivo. Grava uma linha no log; não grava evento de domínio, pois não muda dados.
- Pasta e dias em `config/fluxo.php` (`fluxo.backups.pasta`, `fluxo.backups.dias`). `storage/app/backups/` já fica fora do git pelo `.gitignore` de `storage/app`.
- Agendado todo dia às 3 h de Brasília (`routes/console.php`), meia hora antes da limpeza de contas pendentes, sem rodar em dobro. Localmente, só com `php artisan schedule:work`.
- **Restaurar:** parar o sistema (servidor e `schedule:work`), copiar o arquivo escolhido para `database/database.sqlite` e apagar `database/database.sqlite-wal` e `database/database.sqlite-shm`, se existirem. A cópia sai em modo de diário comum; o sistema volta ao WAL ao abrir o banco. Entra no guia da etapa 9.
- Nos testes, o backup usa uma conexão própria para um SQLite em pasta temporária: o `RefreshDatabase` abre uma transação na conexão padrão, e o `VACUUM` não roda dentro de transação.

### Notas de implementação (etapa 9)

- **MVP concluído.** Guia de como rodar localmente no `README.md`, conferido do zero numa cópia limpa do repositório: `composer run setup`, `fluxo:instalar` (num terminal interativo), servidor, backup e testes.
- Traduções revisadas: termos unificados (board/tablero, card/tarjeta, "log in" e "iniciar sesión" em todo lugar, "añadir" em vez de "agregar", "pendiente de aprobación", "enlaces vigentes"), frases do kit reescritas, cabeçalhos de coluna sem preposição. "Remover" deixou de servir para dois sentidos: o painel de membros usa "Remover do quadro".
- O contador de membros do Início tinha "1 membros" nos três idiomas; agora usa `$tChoice` com singular e plural.
- Mensagens de validação do Laravel nos três idiomas com os nomes dos campos do Fluxo (`validation.attributes`): antes saía "The nome field is required".
- `scripts/traducoes.py` agora reconhece `$tChoice` e textos padrão de propriedades (`$t(props.label ?? '…')`), ignora rótulos de comandos de terminal e avisa quando os marcadores (`:nome`, `:data`…) diferem entre os idiomas.
- Celular (tela simulada de 375 px): Início, quadro, janela do cartão, painel de membros, menu lateral, perfil, login e administração revisados. Os botões de editar e excluir do cartão, que só apareciam ao passar o mouse, agora ficam sempre visíveis em telas de toque (`pointer-coarse`). A tabela de usuários da administração rola na horizontal dentro do próprio quadro.
- **Ainda não testado com o dedo num aparelho real:** o arrastar e soltar por toque (D53). O navegador de teste simula a tela, mas envia mouse.

### Notas de implementação (exportar e importar, D91)

- Formato em `App\Suporte\ArquivoDeQuadro` (comentário no topo com um exemplo). A ordem das listas e dos cartões é a ordem dos arrays; as posições são renumeradas 1, 2, 3… na importação. Uma versão nova do formato só acrescenta campos (etiquetas, checklists, comentários quando existirem), e a importação continua aceitando as anteriores.
- Rotas `GET quadros/{quadro}/exportar` (`quadros.exportar`, qualquer membro; quem não é membro recebe 404) e `POST quadros/importar` (`quadros.importar`, até 10 por minuto). Exportar não grava evento, pois não muda dados.
- Validação com os limites da D76 e tetos de 10 MB por arquivo, 200 listas, 1.000 cartões por lista e 5.000 no total. Qualquer problema dá a mesma mensagem genérica no campo do arquivo, sem nada gravado.
- Na importação, os cartões ficam com quem importou como autor; descrição vazia vale como sem descrição; itens arquivados voltam arquivados, com a data da importação.
- Interface: botão "Exportar (JSON)" no cabeçalho do quadro (download comum, fora do Inertia) e "Importar quadro" no Início, ao lado de "Novo quadro".

### Próximas rodadas

- Fases depois do MVP (Q74, adiada)
- Domínio de produção (quando a VPS for contratada)

---

## Ambiente verificado (2026-12-08)

| Item | Situação |
|------|----------|
| PHP | 8.5.13 (Laravel 13 exige 8.3+) ✅ |
| Extensões | `pdo_sqlite` e `sqlite3` presentes ✅ |
| Composer | 2.8.12 ✅ |
| Node / npm | 22.23.4 / 10.9.9 ✅ |
| CLI `sqlite3` | Não encontrado (opcional, só para inspecionar o banco à mão) |
| Docker | Não verificado |
| Starter kit Vue | Inertia 3, Vue 3, TypeScript, shadcn-vue, Tailwind, Wayfinder, auth via Fortify (login, cadastro, reset de senha, verificação de e-mail, 2FA) |
| Reverb | Broadcasting usa fila por padrão; `ShouldBroadcastNow` envia sem fila |
| Reverb: derrubar conexões de um usuário | **A verificar** antes de implementar (D68) |
