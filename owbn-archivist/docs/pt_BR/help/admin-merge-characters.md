# Merge Characters

Junta dois registros de um mesmo personagem em um só: quando uma aprovação, um novo registro ou um engano deixou o mesmo personagem duas vezes no registro.

## Quem pode usar

O Arquivista, e os administradores do site do Arquivista.

## Como chegar

Em archivist.owbn.net, wp-admin → menu **Archivist** → **Merge Characters**.

## A tela

- **Find the two records** - busque pelo nome do personagem, nome do jogador, email do jogador, ou por `#` e o número do registro. Cada resultado mostra o número, o jogador, a crônica, o tipo, o status e quantos pedidos tem. Marque **Keep** em um e **Duplicate** no outro, e clique em **Compare these two**.
- **Possible duplicates** - registros que têm o mesmo nome de personagem e o mesmo email de jogador. É só um ponto de partida: olhe os dois antes de juntar. O registro com mais pedidos é oferecido como o que fica.
- **Merge record** - todas as junções feitas, da mais nova para a mais antiga, com quem fez, quando e por quê. Cada junção que não foi desfeita tem um botão **Undo**.

### A comparação

- **Keep #A, merge #B into it** - o registro que fica e o duplicado. **Swap: keep the other one** inverte os dois.
- **Avisos** - um PC e um NPC, contas diferentes, emails de jogador diferentes, crônicas diferentes, e pedidos abertos que também vão passar. Um aviso não impede a junção.
- **The two records** - os campos lado a lado. Onde são iguais, diz que são. Onde só o duplicado tem valor, você escolhe **Fill from the duplicate** ou **Leave blank**. Onde os dois têm valor e eles diferem, você escolhe **Keep** ou **Use the duplicate's**.
- **What moves to the kept character** - quantos pedidos, itens de conteúdo aprendido e referências de pedidos passam.
- **The duplicate's grants** - o que acontece com cada acesso: **Moves to the kept character**, **Ends (the kept character has its own)** ou **Stays on the duplicate (already ended)**.
- **Why** - obrigatório. Fica guardado com o registro da junção.

## Tarefas comuns

### Juntar dois registros de um personagem

1. Abra **Merge Characters** e busque o personagem. Olhe a contagem de pedidos: o registro com o histórico costuma ser o que fica.
2. Marque **Keep** nesse registro e **Duplicate** no outro, e clique em **Compare these two**. Ou comece por **Possible duplicates** e clique em **Compare**.
3. Leia os avisos e a tabela. Faça a escolha em cada linha que oferece uma.
4. Escreva o motivo.
5. Clique em **Merge #B into #A**.

A página diz que a junção foi feita e a lista em **Merge record**.

### Desfazer uma junção

1. Abra **Merge Characters** e ache a junção em **Merge record**.
2. Clique em **Undo**. A página diz o que voltou.

### Achar registros que podem ser o mesmo personagem

1. Abra **Merge Characters** e olhe em **Possible duplicates**.
2. Clique em **Compare** num par para ver os dois registros antes de decidir qualquer coisa.

## Bom saber

- **O duplicado não é apagado.** Ele fica arquivado como um alias do personagem que ficou. O link antigo, o UUID antigo e o número de registro antigo abrem o personagem que ficou, e ele deixa de aparecer em listas, buscas, relatórios e seletores.
- **O que passa:** os pedidos do duplicado (os abertos também, que continuam de onde estavam), o conteúdo aprendido, os acessos de Coordenador (a menos que o personagem que ficou já tenha o mesmo) e cada lugar onde um pedido registrou o duplicado como seu personagem.
- **O que não passa:** o texto dos pedidos, as aprovações e as linhas do tempo são registros e não são editados. O acesso do duplicado à própria crônica termina; o personagem que ficou mantém o seu.
- **O vínculo com a conta.** Se o registro que fica não tem conta vinculada e o duplicado tem, o que fica a recebe, e o jogador acha o personagem na conta dele. Escolha **Leave blank** nessa linha para impedir.
- **Ninguém recebe email.**
- **Undo devolve o que a junção moveu.** Um pedido feito no personagem que ficou depois da junção continua nele. Um campo que mudou depois da junção não é devolvido.
- **Desfaça da mais nova para a mais antiga.** Uma junção não pode ser desfeita enquanto o personagem que ela manteve foi juntado a outro; desfaça primeiro essa junção mais nova.

## Solução de problemas

- **"Say why these two are being merged."** O motivo é obrigatório.
- **"That is one character, not two."** O mesmo registro foi escolhido duas vezes.
- **"The character to keep was already merged into another one."** Escolha o registro em que ele foi juntado.
- **"The duplicate was already merged into another character."** Ele já é um alias. Não há mais nada a fazer.
- **"The primary was merged into another character since. Undo the later merge first."** Desfaça a junção mais nova em **Merge record**, e depois esta.
- **O botão Merge está cinza.** Uma tabela do banco de dados em que a junção escreve não consegue desfazer uma junção que falhou, então a junção não roda. Fale com a equipe Web.

## Relacionados

- [Ficha do Personagem](registry-detail.md)
- [Archivist Registry](registry.md)
- [Account Sync](admin-account-sync.md)
- [Guia do Arquivista](../admin-guide.md#personagens-e-o-registro)
