# Visibilidade por cargo no Elementor

Mostre um widget, contêiner, seção ou coluna do Elementor só para membros que têm certos cargos da OWbN.

## Quem pode usar

Quem pode editar a página no Elementor.

## Como chegar

Abra a página no Elementor, selecione o elemento e vá em **Advanced** → **AccessSchema Visibility**.

## A tela

- **Restrict by AccessSchema** - ligado, só os cargos em **Visible to** veem o elemento. Desligado, todo mundo o vê como sempre.
- **Visible to** - um cargo por linha. Um membro vê o elemento quando qualquer cargo dele combina com qualquer linha.

## Escrevendo os cargos

| Linha | Quem vê |
| ----- | ------- |
| `chronicle/*/hst` | O HST de qualquer crônica |
| `chronicle/kony/hst` | Só o HST da KONY |
| `chronicle/kony/**` | Quem tem qualquer cargo na KONY |
| `coordinator/**` | Quem tem um cargo de coordenador |
| `exec/*/coordinator` | Qualquer coordenador executivo |

- `*` vale por uma parte do caminho, `**` por qualquer número de partes.
- O curinga tem de ser uma parte inteira: `chronicle/k*/hst` não combina com nada.
- Os caminhos ficam no singular e em inglês: `chronicle`, `coordinator`, `exec`. `chronicles/*/hst` não combina com ninguém.
- Maiúsculas e espaços sobrando não importam.

## Tarefas comuns

### Mostrar um bloco só para HSTs

1. Selecione o contêiner que tem o bloco.
2. Em **Advanced** → **AccessSchema Visibility**, ligue **Restrict by AccessSchema**.
3. Em **Visible to**, digite `chronicle/*/hst`.
4. Clique em **Publish**.

### Mostrar um bloco para a equipe de uma crônica

1. Ligue **Restrict by AccessSchema** no bloco, como acima.
2. Ponha uma linha por cargo: `chronicle/kony/hst`, `chronicle/kony/ast`, `chronicle/kony/staff`.
3. Clique em **Publish**.

## Bom saber

- Visitantes sem login, quem não tem um cargo que combine, e todo mundo quando **Visible to** está vazio não recebem nada. O elemento fica fora da página, então nem aparece no código-fonte.
- Restringir um contêiner restringe tudo o que está dentro dele.
- O editor do Elementor sempre mostra os elementos restritos, para que você ainda possa editá-los. Para conferir o que os membros veem, abra a página com uma conta que tem o cargo e com uma que não tem.
- Cada site guarda uma cópia dos cargos dos membros. Uma mudança no servidor de cargos chega ao site em cerca de 15 minutos; **Refresh my Roles**, debaixo do seu nome na barra de administração, busca os seus na hora.
- O texto restrito fica fora da busca e dos feeds do site.
- Vale para os widgets e contêineres clássicos do Elementor, os nossos e os do próprio Elementor. Os elementos v4 mais novos do Elementor não têm isso.

## Solução de problemas

- **Alguém com o cargo não vê.** Confira se a linha está no singular e escrita como o cargo. Depois peça para a pessoa clicar em **Refresh my Roles**.
- **Ninguém vê.** **Visible to** está vazio, ou nenhuma linha combina com um cargo de verdade.
- **Todo mundo vê.** **Restrict by AccessSchema** está desligado, ou uma linha é só `**`.

## Relacionados

- [Configurações do accessSchema](settings-accessschema.md)
- [Título, categorias e tags no Elementor](elementor-post-details.md)
- [Solução de problemas do OWBN Core](troubleshooting.md)
