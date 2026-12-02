# Campanha "Grants — Gravidez (Brasil)" — Itaguaí

Plano pronto para montar, de 02/12/2026. A campanha leva cada grupo de anúncios para a matéria do guia da
gravidez que responde àquela busca: a página fala exatamente do que a pessoa procurou, o que tende a
subir o índice de qualidade e a taxa de cliques (o Ad Grants pede 5% na conta) e leva à calculadora, que
é onde o cadastro (a conversão) acontece.

Arquivo para montar: [`gravidez-itaguai.json`](./gravidez-itaguai.json) (títulos, descrições, palavras com
o tipo de correspondência, negativas, sitelinks, frases de destaque e snippet). Todos os textos foram
conferidos contra os limites do Google Ads (30 caracteres no título, 90 na descrição, 25 no sitelink).

## Antes de montar

1. **Ligar a conta de Itaguaí no AdCopilot** (app.adcopilot.cloud/accounts). Em 02/12 só a conta do Rio
   estava ligada; há uma segunda conta cadastrada (555-228-6564) desligada, que pode ser a de Itaguaí.
   **Nada desta campanha entra na conta do Rio.**
2. **Publicar o guia** (`/gravidez/` e as oito matérias). O Google revisa a página de destino de cada
   anúncio; página que não abre reprova o anúncio.
3. **Conversão**: criar na conta de Itaguaí a ação "Cadastro do calendário da gestação" e disparar a
   tag no cadastro da calculadora, só com consentimento de marketing (pequena mudança no `gravidez.js`,
   publicada com OK). O Ad Grants exige conversão medida.

## A campanha

| Item | Valor |
| --- | --- |
| Tipo | Pesquisa, só Google (sem parceiros de pesquisa nem rede de display) |
| Orçamento | US$ 329 por dia (o máximo do Ad Grants), para buscar o uso do crédito de US$ 10 mil |
| Lance | Maximizar cliques, com teto de US$ 2 por clique (regra do Ad Grants) |
| Local | Brasil, só pessoas que estão no Brasil (presença) |
| Idioma | Português |
| Status | Criada **pausada**; quem liga é o responsável, na tela do Google Ads |

## Grupos de anúncios e páginas de destino

| Grupo | Página | Palavras | Exatas principais (buscas por mês no Brasil) |
| --- | --- | --- | --- |
| Calculadora gestacional | `/calculadora-gestacional/` | 10 | calculadora gestacional (135.000), calculadora de gravidez, idade gestacional (27.100), data provável do parto (4.400), calcular semanas de gravidez (4.400) |
| Tabela gestacional e semana a semana | `/gravidez/semana-a-semana/` | 10 | tabela gestacional (49.500), semanas de gravidez em meses (6.600), trimestres da gravidez (1.600) |
| Sintomas de gravidez | `/gravidez/sintomas-de-gravidez/` | 8 | sintomas de gravidez (201.000), primeiros sintomas de gravidez (27.100), sinais de gravidez (22.200) |
| Pré-natal no SUS | `/gravidez/pre-natal/` | 10 | pré natal (14.800), exames pré natal (1.600), pré natal sus (1.600) |
| Vacinas da gestante | `/gravidez/pre-natal/` | 10 | vacina dtpa gestante (8.100), vacina bronquiolite gestante (9.900) |
| Sinais de alerta na gravidez | `/gravidez/sinais-de-alerta/` | 10 | pré eclâmpsia (14.800), diabetes gestacional (33.100), sangramento na gravidez (18.100) |
| Cuidados no dia a dia | `/gravidez/cuidados-no-dia-a-dia/` | 8 | enjoo na gravidez (5.400) |
| Direitos da gestante | `/gravidez/direitos-da-gestante/` | 10 | licença maternidade (60.500), direitos da gestante (880), estabilidade gestante (8.100) |
| Plano de parto | `/gravidez/direitos-da-gestante/` | 6 | plano de parto (8.100) |
| Trabalho de parto | `/gravidez/trabalho-de-parto/` | 11 | tampão mucoso (74.000), contração de treinamento (27.100), sinais de trabalho de parto (1.600) |
| Bolsa da maternidade | `/gravidez/trabalho-de-parto/` | 7 | o que levar na mala da maternidade (2.400) |
| Pós-parto e amamentação | `/gravidez/pos-parto-e-amamentacao/` | 9 | pega correta amamentação (3.600), pós parto (1.900) |

Volumes do Planejador de palavras-chave do Google (Brasil, português, média de 12 meses), consultados em
02/12/2026. Cada grupo tem dois anúncios responsivos; a maioria das palavras é de frase, e as de maior
volume entram também como exatas (no Rio, a exata mostrou o anúncio em 11% a 12% das buscas, com CTR
perto de 6%).

Ficaram de fora, de propósito: "teste de gravidez" e "bolsa da maternidade" sozinhas (buscas de compra,
que derrubam a taxa de cliques) e palavras soltas como "gravidez" e "amamentação" (o Ad Grants não
aceita palavra-chave de uma palavra só).

## Negativas da campanha

69 negativas de frase: gravidez de animais (gata, cadela, égua…), compra
(comprar, preço, loja, farmácias e lojas online), "homem" e "psicológica", aborto e remédios abortivos,
tentantes (engravidar, ovulação), trabalhos escolares (pdf, resumo, tcc, concurso), INSS e salário-
maternidade (a matéria não trata do pedido ao INSS), atendimento particular e planos de saúde, e
"perto de mim". Lista completa no JSON.

## Extensões

- Sitelinks: Calculadora gestacional, Sinais de alerta, Pré-natal no SUS, Guia da gravidez, Trabalho de
  parto, Direitos da gestante.
- Frases de destaque: Gratuito · Com base no SUS · Fontes oficiais · Calendário por e-mail · Cruz
  Vermelha Brasileira · Sem venda de produtos.
- Snippet (Serviços): Calculadora gestacional, Calendário do pré-natal, Guia de sintomas, Lista da
  maternidade.

## Primeira semana

- Ler a cada 2 ou 3 dias: impressões, cliques, CTR por grupo e por palavra, e os termos de pesquisa.
- Palavra com 300 impressões ou mais e CTR abaixo de 5%: propor pausa (a regra usada no Rio).
- Termos de pesquisa fora do assunto viram negativas.
- Depois de cerca de 30 cadastros medidos, testar "Maximizar conversões", que tira o teto de US$ 2.
