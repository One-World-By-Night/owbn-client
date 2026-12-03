# Away

Diga o que acontece com os pedidos que esperam o seu escritório enquanto você está fora. Escolha uma das quatro opções, dê uma data de início e uma data de fim, e ela roda sozinha.

## Quem pode usar

Um Coordenador, para o próprio escritório. Um Sub-Coordenador pode usar **Delegate** para o próprio cargo. O Arquivista e a Exec podem definir ou desligar uma pausa de qualquer escritório, para o Coordenador que esqueceu.

## Como chegar

Em archivist.owbn.net, wp-admin → menu **Archivist** → **Away**. O item só aparece para quem tem um cargo de Coordenador ou Sub-Coordenador, e para o Arquivista e a Exec.

## A tela

- **Deny all new requests** - todo pedido novo que chega à sua Coordinator Review entre as duas datas é recusado na hora, e quem pediu é avisado. Os pedidos que já esperam ficam como estão.
- **Hold all new requests** - o relógio de 14 dias do Bump Bump Pass para em todo pedido novo que chega à sua Coordinator Review entre as duas datas, e começa quando a pausa acaba. Os pedidos que já esperam continuam contando.
- **Hold all clocks** - o relógio de 14 dias do Bump Bump Pass para em todos os pedidos que esperam você, novos e já em espera, entre as duas datas. Ele continua de onde parou.
- **Delegate** - a pessoa que você indicar vê todos os pedidos que esperam você, agora e conforme chegam os novos, e pode aprová-los. Você também os vê.
- **Start date** - em branco, é agora.
- **End date** - o último dia da pausa, incluído. Em branco, vale até você desligar.
- **Delegate** - o email da conta da pessoa. Só para **Delegate**.
- **Message** - vai no relatório de quinta-feira para a lista de Coordenadores e no email para o seu delegado. Quem pediu também a lê: na nota do pedido recusado com **Deny all new requests**, e numa nota no pedido e em um email com **Hold all new requests**, **Hold all clocks** e **Delegate**.
- **Turn it off** - encerra a pausa atual.
- **Recent** - as últimas pausas do escritório.
- O Arquivista e a Exec também veem um seletor **Office** e **Running now**, todas as pausas em andamento, de qualquer escritório.

## Tarefas comuns

### Recusar pedidos novos enquanto você está fora

1. Abra **Away**.
2. Escolha **Deny all new requests**, defina as datas e escreva uma linha para quem pediu ler.
3. Clique em **Start the break**.

### Segurar pedidos novos enquanto você está fora

1. Abra **Away**.
2. Escolha **Hold all new requests**, defina as datas e, se quiser, escreva uma linha.
3. Clique em **Start the break**.

### Parar todos os relógios

1. Escolha **Hold all clocks**, defina as datas e clique em **Start the break**.

### Passar seus pedidos para outra pessoa

1. Escolha **Delegate** e digite o email da conta dela.
2. Defina as datas e clique em **Start the break**. Ela recebe um email, e todo pedido que espera você agora espera por ela também.

### Voltar mais cedo

1. Abra **Away** e clique em **Turn it off**.

## Bom saber

- Uma pausa por escritório de cada vez. Começar uma nova encerra a antiga.
- Nada aqui aprova um pedido. Uma pausa só para o relógio; todo pedido continua esperando um Coordenador. **Deny all new requests** é a única opção que recusa algo.
- **Deny all new requests** olha só os pedidos que chegam à Coordinator Review depois que a pausa começa. Os que já esperam não são tocados. Um pedido para dois escritórios é recusado se qualquer um deles estiver fora. Quem pediu é avisado e pode enviar de novo quando você voltar.
- **Hold all new requests** olha só os pedidos que chegam à Coordinator Review depois que a pausa começa. Os que já esperam continuam contando. Um pedido para dois escritórios é segurado se qualquer um deles estiver em pausa.
- **Hold all clocks** conta só os pedidos que ainda esperam o seu escritório. Quando um pedido espera dois escritórios e o seu já aprovou, a sua pausa deixa de segurá-lo.
- **Delegate** funciona ao seu lado. Qualquer um dos dois pode aprovar, e vale para o escritório. Quando a pausa acaba, o delegado sai de todos os pedidos em que não agiu; o que ele aprovou continua aprovado.
- Com **Hold all new requests**, **Hold all clocks** e **Delegate**, o pedido que chega à sua Coordinator Review durante a pausa recebe uma nota na linha do tempo e quem pediu recebe um email: seu escritório, o último dia da pausa, o que isso significa para o pedido (o relógio para, ou o delegado pode aprovar) e a sua mensagem. Com **Hold all clocks** e **Delegate**, os pedidos que já esperam recebem a mesma nota e o mesmo email quando a pausa entra em vigor. Cada pedido é avisado uma vez por pausa.
- Um delegado pode ser qualquer pessoa com conta no site do Arquivista. A busca é por email.
- Uma pausa que começa depois não faz nada até a data de início. Um delegado entra na verificação por hora seguinte.
- A janela de feriados do regulamento (da 4ª quinta-feira de novembro até 3 de janeiro) e as janelas de eleição param o relógio sozinhas, com ou sem pausa. Veja [Archivist Settings](admin-settings.md).

## Solução de problemas

- **"No account has that email address."** A pessoa ainda não tem conta no site do Arquivista. Peça que ela entre uma vez, ou confira o email.
- **O delegado ainda não vê um pedido.** A pausa não começou, ou a verificação por hora não rodou. Um pedido novo chega a ele na hora.
- **O item Away não aparece.** Você não tem cargo de Coordenador nem de Sub-Coordenador aqui. Os cargos chegam ao OAT em cerca de quinze minutos, ou quando você entra de novo.

## Relacionados

- [Approval Flow](approval-flow.md)
- [Archivist Settings](admin-settings.md)
- [Who Can Do What](roles.md)
