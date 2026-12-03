# Archivist Settings

As configurações do próprio OAT no site do Arquivista: quem pode criar personagens, as regras de regulamentação, e a taxonomia de criaturas.

## Quem pode usar

Contas com o acesso do Arquivista no site do Arquivista.

## Como chegar

Em archivist.owbn.net, wp-admin → menu **Archivist** → **Settings**.

## A tela

Três abas:

- **General** - **Character Creation — Allowed Roles**: um padrão de cargo por linha, com `*` para qualquer slug, como `chronicle/*/hst`, `coordinator/*/coordinator` e `exec/*/coordinator`. Quem tem um cargo que corresponde pode criar personagens em Fazer um Pedido; deixe vazio para que todos com login possam criar. Os jogadores (um cargo player/approved, ou um cargo de Player em uma crônica) sempre podem criar o próprio PC, diga a lista o que disser. **Auto-approval notice to Council** - os endereços avisados quando o Bump Bump Pass aprova um pedido; vazio não avisa ninguém. **Bump Bump Pass: Genre Coordinator elections** - uma eleição por linha, como `2027-03-01 to 2027-03-20`, ou só a data de início enquanto ela corre. O relógio de 14 dias para do início até uma semana depois do fim, e nenhum pedido passa pelo Bump Bump Pass até a data de fim entrar. O relógio também para da 4ª quinta-feira de novembro até 3 de janeiro, todo ano, sem configuração. **Clock stopped** lista os períodos contados agora. **Thursday report: Bump Bump Pass** - os endereços que recebem, toda quinta-feira ao meio-dia (Eastern), um email de web@owbn.net com cada pedido que espera na Coordinator Review, o escritório, um link para ele e os dias que faltam; começa em owbn-coords@owbn.net, e vazio desliga. Abaixo, quando sai o próximo e quando saiu o último. **Save, then email me a copy now** grava e envia uma cópia só para o seu endereço. **Save Settings** grava.
- **Regulation Rules** - veja [Regulation Rules](admin-regulation-rules.md).
- **Creature Taxonomy** - veja [Creature Taxonomy](admin-taxonomy.md).

## Tarefas comuns

### Deixar outro cargo criar personagens

1. Em **General**, inclua o padrão do cargo em uma linha própria.
2. Clique em **Save Settings**.

## Bom saber

- Administradores do site sempre podem criar personagens, diga a lista o que disser. Os jogadores também, para o próprio PC.
- A lista diz quem pode criar. Onde: a staff só nas crônicas em que é staff, e um jogador só o próprio PC, em qualquer crônica, onde o HST dela o aprova; Coordenadores e os escritórios executivos em qualquer uma.
- Os outros sites da OWbN leem esta lista pelo site do Arquivista e guardam uma cópia por cinco minutos. Se não conseguem lê-la, ninguém além dos administradores do site cria personagens ali até conseguirem.

## Solução de problemas

- **Alguém com o cargo ainda não consegue criar personagens.** Os cargos dessa pessoa chegam ao OAT em cerca de quinze minutos, ou quando ela entra de novo.

## Relacionados

- [Regulation Rules](admin-regulation-rules.md)
- [Creature Taxonomy](admin-taxonomy.md)
- [Quem Pode Fazer o Quê](roles.md)
