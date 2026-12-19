# R&U Request

Registra os itens regulamentados de um personagem: as regras de Regulation & Usage em que ele se encaixa, e os Coordenadores que as controlam.

## Quem pode usar

Quem registra: Jogadores para os próprios personagens, e a staff para os da sua crônica.

## Como chegar

No site: a página Archivist Submit → Domain **Character Lifecycle** → Form **R&U Request**. No wp-admin: Archivist → Workspace → aba **New Submission**.

## A tela

| Campo | Obrigatório | O que preencher |
| --- | --- | --- |
| Chronicle | Sim | Procure a crônica. |
| Character Name | Sim | Procure um personagem que já existe ou crie um novo. |
| Character Status | - | Escolha um. Opções: Active, Dead, Inactive, Removed IC, Removed OOC. |
| Regulation Rules | - | Escolha as regras de regulamentação que se aplicam. Cada regra escolhida tem uma caixa para dizer qual item é (por exemplo **Merit: Earth Feeder**). Uma regra pode ser escolhida mais de uma vez; aí todas as caixas dela precisam dizer qual. |
| Controlling Coordinator(s) | - | Preenchido sozinho a partir das regras escolhidas. |
| Add another character | - | Adiciona um bloco com Character Name, Character Status e Regulation Rules próprios, para registrar o mesmo tipo de pedido para outro personagem de uma vez. **Remove** tira um bloco. Até 10 personagens no total. |
| Coordinators Who Must Approve | - | Marque cada coordenador cujo poder, regra ou item isto usa (por exemplo, necromancia: o Coordenador Giovanni). Cada um que você marcar precisa aprovar, a menos que toda regra escolhida seja só um aviso para o personagem (como um Reputation Merit em um NPC): nesse caso o escritório marcado é avisado quando o pedido é aprovado e não precisa aprovar. Uma regra que não diz qual coordenador também precisa disso: nada é presumido a partir do personagem, então com nada marcado o pedido é recusado até você marcar um. Uma regra que pede o coordenador do clã ou da seita do personagem vai para ele sozinha. |

O formulário preenche **Submitted By** e o seu email a partir da sua conta.

Os revisores preenchem os próprios campos na página do pedido: **Review Note**, **Coordinator Note**, **Resolution Notes**, **Resolution Type**.

### Para onde vai

Submission → Staff Review (o HST da crônica) → Coordinator Review, quando uma regra pede um Coordenador → Archivist Review. Quando você é o Coordenador de um escritório a que o pedido pertence, a Staff Review é pulada e o pedido vai direto para a Coordinator Review.

## Tarefas comuns

### Registrar vários personagens num só pedido

1. Preencha o primeiro personagem e as regras dele como de costume.
2. Clique em **Add another character** e preencha o bloco que aparece: o personagem, o status e as regras. Repita para cada personagem. Use **Remove** num bloco que você não quer.
3. Marque **Coordinators Who Must Approve** uma vez; vale para todos os personagens.
4. Clique em **Submit Request**. Cada regra de cada personagem vira uma linha. As linhas da mesma crônica com os mesmos aprovadores abrem juntas como uma só página de pedido; as linhas de outra crônica, ou que vão para outro coordenador, são registradas como pedidos separados.

### Registrar vários itens sob uma mesma regra

1. Escolha a regra e escreva o primeiro item na caixa ao lado (por exemplo **Merit: Earth Feeder**).
2. Escolha a mesma regra de novo para o próximo item e escreva-o na caixa nova. Repita para cada item.
3. Clique em **Submit Request**. Cada cópia vira uma linha própria, descrita como a regra seguida do que a caixa dela diz.

### Registrar

1. Abra Fazer um Pedido e escolha **Character Lifecycle**, depois **R&U Request**.
2. Preencha os campos acima; o formulário marca com estrela os que têm Sim.
3. Clique em **Submit Request** e acompanhe pela página do pedido.

## Bom saber

- Escolha todas as regras em que o item se encaixa; **Controlling Coordinator(s)** se preenche a partir delas e decide quem revisa.
- Uma regra marcada como Elevated quer dizer que um Coordenador precisa agir; o pedido não se aprova sozinho.
- **Vários personagens.** Cada personagem extra pega a própria crônica do personagem que você escolhe, então um pedido pode cobrir personagens de crônicas diferentes. Cada uma dessas linhas vai para o HST da própria crônica.
- **Várias regras, uma página de pedido.** Cada regra que você escolhe vira uma linha: o próprio pedido e, depois de aprovado, a própria entrada no personagem. As linhas que têm os mesmos aprovadores abrem juntas numa só página, onde quem revisa pode aprovar todas de uma vez ou vetar uma linha. Uma linha que vai para outro Coordenador é registrada como um pedido separado.
- Marque em **Coordinators Who Must Approve** todo coordenador cujo poder, regra ou item o pedido usa; cada um precisa aprovar antes de o pedido seguir, a menos que toda regra escolhida seja só um aviso para o personagem (como um Reputation Merit em um NPC): nesse caso o escritório só é avisado depois da aprovação. Uma regra que não diz qual coordenador (como "Appropriate Coordinator") nunca vai para o coordenador do clã ou da seita do personagem por suposição: você precisa marcar um. Só uma regra que pede o coordenador do clã ou da seita vai para ele sozinha.

## Solução de problemas

- **"Submission failed. Please check the form and try again."** Um campo obrigatório está vazio. Preencha todos os campos marcados com Sim acima.
- **"... is picked more than once. In the box beside each one, say which one it is."** Uma regra está no formulário mais de uma vez e uma das caixas dela está vazia. Preencha todas as caixas ao lado dessa regra.

## Relacionados

- [Como um Pedido Anda](approval-flow.md)
- [Fazer um Pedido](submit.md)
- [Referência dos Campos](form-field-reference.md)
