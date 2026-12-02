<?php
/** Texto para colar na IA junto com os boletins. */
function prompt_ia(): string
{
    $lista = implode(', ', DISCIPLINAS);
    return <<<TXT
Vou enviar os boletins dos alunos de uma turma do 9º ano do Ensino Fundamental.

⚠️ REGRA PRINCIPAL (OBRIGATÓRIA) ⚠️
A média de cada disciplina é calculada SOMENTE com o 1º, 2º e 3º PERÍODO.
O 4º PERÍODO NÃO ENTRA NA CONTA, de jeito nenhum, mesmo que a nota dele apareça no boletim
(alguns alunos ainda não têm o 4º período fechado).

Fórmula, para CADA aluno e CADA disciplina:
    média = (nota do 1º período + nota do 2º período + nota do 3º período) ÷ 3

- Divida SEMPRE por 3. Nunca por 4. Nunca pela quantidade de notas do boletim.
- Ignore também qualquer coluna de "média", "média anual", "MF" ou "resultado"
  que já venha pronta no boletim: calcule você mesmo com as 3 notas.
- Arredonde para 2 casas decimais (ex.: 8.33, 7.67, 9.00).

Exemplo: 1º período = 8,0 · 2º período = 7,5 · 3º período = 9,0 · 4º período = 6,0
         média = (8,0 + 7,5 + 9,0) ÷ 3 = 24,5 ÷ 3 = 8.17   ← o 6,0 do 4º período foi IGNORADO.

DISCIPLINAS (use exatamente estes nomes):
{$lista}

REGRAS
- Copie o nome do aluno exatamente como está no boletim, completo.
- "matricula" é o número de matrícula SIGE do boletim. Se não houver, deixe "".
- Se faltar a nota do 1º, do 2º ou do 3º período em uma disciplina, NÃO calcule e NÃO invente: deixe essa
  disciplina FORA de "medias" e avise depois do JSON qual aluno e disciplina ficaram sem nota.
- Use ponto como separador decimal (8.33, não 8,33).
- Se alguma nota estiver ilegível, NÃO chute: avise depois do JSON.

FORMATO DA RESPOSTA
Responda com o JSON abaixo, válido, sem comentários dentro dele:

{
  "turma": "9º Ano A",
  "ano_letivo": "2026",
  "alunos": [
    {
      "nome": "NOME COMPLETO DO ALUNO",
      "matricula": "123456",
      "medias": {
        "Língua Portuguesa": 8.33,
        "Arte": 9.00,
        "Educação Física": 9.50,
        "Língua Inglesa": 7.67,
        "Matemática": 7.00,
        "Ciências": 8.17,
        "História": 8.00,
        "Geografia": 7.60,
        "Ensino Religioso": 9.00
      }
    }
  ]
}

Inclua TODOS os alunos dos boletins enviados, um objeto por aluno, na mesma ordem.

Antes de responder, confira: cada média usou só o 1º, 2º e 3º período e foi dividida por 3? O 4º período ficou de fora?
TXT;
}
