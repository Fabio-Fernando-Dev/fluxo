# Fluxo

Planejador de tarefas em quadros, listas e cartões, para uma equipe pequena. Feito com Laravel 13, Vue 3 (Inertia) e SQLite.

As decisões de produto e de arquitetura estão em [`DESIGN.md`](DESIGN.md): o que entra no MVP, o porquê de cada escolha e notas de implementação de cada etapa.

## O que o MVP faz

- **Acesso só por convite:** o Administrador gera um link de convite; a pessoa cria a conta e aguarda aprovação. Não há cadastro público.
- **Quadros, listas e cartões:** criar, renomear, excluir e arrastar para reordenar (também entre listas).
- **Membros e papéis:** Gerente, Supervisor, Usuário e Leitor, cada um com suas permissões. O Administrador pode tudo em qualquer quadro.
- **Cartão:** descrição em Markdown, data de entrega com destaque de atraso (no fuso de quem vê), endereço próprio para compartilhar.
- **Três idiomas:** português (Brasil), inglês e espanhol, escolhidos no perfil.
- **Segurança:** autenticação em dois fatores (obrigatória para o Administrador) e chaves de acesso (passkeys).
- **Exportar e importar quadros em JSON:** "Exportar (JSON)" no quadro baixa as listas e os cartões; "Importar quadro" no Início cria um quadro novo a partir desse arquivo.
- **Backup diário** do banco, mantendo 14 dias.
- Toda alteração de dados grava um evento em `eventos_dominio`, base para histórico, tempo real e desfazer nas próximas fases.

## Requisitos

- PHP 8.3 ou mais novo, com as extensões que o Laravel pede e `pdo_sqlite`
- Composer 2
- Node.js 22 e npm

## Instalação

Na pasta do projeto:

```bash
composer run setup
```

Esse comando instala as dependências do PHP e do front, cria o `.env` a partir do `.env.example`, gera a chave da aplicação, cria o banco SQLite em `database/database.sqlite` com as tabelas e compila o front.

Depois, crie o Administrador. O comando pergunta nome, e-mail e senha, então rode-o num terminal (não aceita respostas por pipe):

```bash
php artisan fluxo:instalar
```

No primeiro login, o Administrador precisa ativar a autenticação em dois fatores com um aplicativo autenticador (Google Authenticator, Aegis, 1Password etc.).

## Rodando

```bash
composer run dev
```

Sobe, juntos, o servidor em <http://localhost:8000>, o Vite (que recarrega o front a cada alteração), a fila e o leitor de logs. Para parar, `Ctrl+C`.

### Tarefas diárias

Duas tarefas rodam pelo agendador do Laravel, no horário de Brasília:

| Horário | Comando                  | O que faz                                             |
| ------- | ------------------------ | ----------------------------------------------------- |
| 3h00    | `fluxo:backup`           | Cópia do banco, mantendo 14 dias                      |
| 3h30    | `fluxo:limpar-pendentes` | Apaga contas que aguardam aprovação há mais de 7 dias |

Localmente, o agendador só roda com este comando aberto num terminal:

```bash
php artisan schedule:work
```

Em produção, um cron chama `php artisan schedule:run` a cada minuto.

## Primeiros passos no sistema

1. Entre como Administrador e vá em **Administração**.
2. Clique em **Convidar** e envie o link à pessoa (ele vale 48 horas e para uma única conta).
3. Depois que ela criar a conta, aprove-a na mesma tela.
4. No **Início**, crie um quadro: você vira o Gerente dele. Em **Membros**, adicione as pessoas com o papel de cada uma.

Quem esquecer a senha pede ao Administrador um **link de senha** (vale 4 horas), gerado na tela de Administração.

## Idioma

Cada pessoa escolhe o idioma no **Perfil** (português, inglês ou espanhol). Em "Automático", vale o idioma do navegador. O fuso horário também é ajustável ali.

As traduções ficam em `lang/pt_BR.json`, `lang/en.json` e `lang/es.json`, com o texto em português como chave. Para conferir se o código usa alguma chave sem tradução, ou se sobrou alguma:

```bash
python3 scripts/traducoes.py
```

Para incluir chaves novas, veja o uso no início de `scripts/traducoes.py`.

## Backup e restauração

Para fazer uma cópia agora, sem esperar o agendador:

```bash
php artisan fluxo:backup
```

As cópias ficam em `storage/app/backups/`, com nomes como `fluxo-2026-12-10-060000.sqlite` (data e hora em UTC). Cada cópia é conferida antes de ser aceita; as com mais de 14 dias são apagadas a cada execução.

Para restaurar uma cópia:

1. Pare o sistema (`composer run dev` e `schedule:work`).
2. Copie o arquivo escolhido por cima do banco:
    ```bash
    cp storage/app/backups/fluxo-AAAA-MM-DD-HHMMSS.sqlite database/database.sqlite
    ```
3. Apague os arquivos auxiliares do banco, se existirem:
    ```bash
    rm -f database/database.sqlite-wal database/database.sqlite-shm
    ```
4. Suba o sistema de novo.

## Testes e verificações

```bash
php artisan test
```

Antes de rodar os testes depois de mudar o front, compile-o com `npm run build`.

Outras verificações usadas no projeto:

| Comando                      | O que confere                     |
| ---------------------------- | --------------------------------- |
| `vendor/bin/phpstan analyse` | Tipos no PHP (Larastan)           |
| `vendor/bin/pint --test`     | Formatação do PHP                 |
| `npm run types:check`        | Tipos no front (TypeScript e Vue) |
| `npm run check`              | Lint e formatação do front        |

## Comandos do Fluxo

| Comando                              | O que faz                                        |
| ------------------------------------ | ------------------------------------------------ |
| `php artisan fluxo:instalar`         | Cria o Administrador (só se ainda não houver um) |
| `php artisan fluxo:transferir-admin` | Passa o papel de Administrador para outra conta  |
| `php artisan fluxo:backup`           | Faz uma cópia do banco e apaga as antigas        |
| `php artisan fluxo:limpar-pendentes` | Apaga contas pendentes há mais de 7 dias         |

## Licença

[MIT](LICENSE).
