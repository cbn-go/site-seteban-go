# Marca SETEBAN-GO

Arquivos de marca recortados do **Manual de Identidade Visual do SETEBAN-GO, versão 1.0 (novembro de 2026)**.
O manual traz o logotipo em vetor; os SVGs abaixo saíram dele com `pdftocairo -svg` e foram só recortados pelo `viewBox`, sem redesenho. Os cartões e fundos das páginas foram removidos, e todos os SVGs têm fundo transparente.

| Arquivo | Origem no manual | Uso |
| --- | --- | --- |
| `logo-horizontal.svg` | Pág. 3, "Horizontal" (colorida, com degradês) | Cabeçalho do site e assinaturas, **sobre fundo claro**. Largura mínima de 160 px. |
| `logo-horizontal-branco.svg` | Pág. 3, "Horizontal" (texto) + pág. 4, "Monocromática branca sobre azul" (emblema chapado) | Sobre o Azul Profundo `#14254A`, o Vermelho Chama ou fotos escuras: rodapé e imagem de compartilhamento. |
| `simbolo.svg` | Pág. 3, "Símbolo" (globo com a chama) | Favicon, avatar e ícones. Largura mínima de 32 px. **Não substitui a marca** em peças oficiais. |
| `share/seteban-go-share.svg` | Composição própria (fonte editável) | Fonte da imagem de compartilhamento. Usa Montserrat do Google Fonts. |
| `share/seteban-go-share.png` | Gerado a partir do SVG acima | Imagem padrão do OpenGraph e do Twitter Card, com 1200 × 630 px. |

## Observações

- O manual não traz a versão horizontal branca. Ela junta o nome e o subtítulo da horizontal (pág. 3), com preenchimento `#FFFFFF`, ao emblema chapado da versão monocromática branca (pág. 4), escalado para a mesma caixa do emblema colorido. É o que o manual pede: degradês nas versões coloridas e emblema chapado nas monocromáticas.
- O miolo do globo é vazado nos arquivos. Na versão colorida, ele mostra o fundo claro por baixo, como no manual.
- Respeite a área de proteção do manual: a medida "x" é a altura das maiúsculas de "SETEBAN", em volta de toda a marca.
- Não distorça, não gire, não troque as cores, não mude a transparência e não aplique a marca sobre fundo sem contraste ou poluído (pág. 8).

## Imagem de compartilhamento

Fundo Azul Profundo `#14254A`, logotipo horizontal branco, um fio Vermelho Chama `#E52421`, "Teologia ao seu alcance" em Montserrat ExtraBold branco e "Bacharel Livre em Teologia · Goiânia · Anápolis · Rio Verde" em Montserrat Medium `#BCC7DC`. Todo o conteúdo fica a pelo menos 80 px das bordas.

Para regenerar o PNG, coloque o SVG num HTML de 1200 × 630 que carregue a Montserrat (pesos 500 e 800) do Google Fonts. Depois tire a captura com o Edge headless (`--window-size=1200,630 --virtual-time-budget=8000 --screenshot`) e confira com o PIL se o tamanho é exatamente 1200 × 630.

## Regra do nome

**Nunca escreva "SETEBANGO" como logotipo em texto** nem redigite o nome em outra fonte: use sempre estes arquivos (manual, pág. 7). No texto corrido, o nome é **SETEBAN-GO**, com hífen. Por extenso, é Seminário Teológico Batista Nacional de Goiás.
