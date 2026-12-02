<?php
/** Texto para colar na IA junto com os boletins. */
function prompt_ia(): string
{
    $lista = implode(', ', DISCIPLINAS);
    return <<<TXT
Vou enviar os boletins dos alunos de uma turma do 9º ano do Ensino Fundamental.

TAREFA
Para CADA aluno e CADA disciplina, use SOMENTE as notas do 1º, 2º e 3º PERÍODO (bimestre).
NÃO use a nota do 4º período, mesmo que ela apareça no boletim.
Calcule a MÉDIA ARITMÉTICA: (nota do 1º período + nota do 2º período + nota do 3º período) ÷ 3.
Arredonde o resultado para 2 casas decimais (ex.: 8.33, 7.67, 9.00).

DISCIPLINAS (use exatamente estes nomes):
{$lista}

REGRAS
- Copie o nome do aluno exatamente como está no boletim, completo.
- "matricula" é o número de matrícula SIGE do boletim. Se não houver, deixe "".
- Se faltar a nota de algum dos 3 períodos em uma disciplina, NÃO calcule e NÃO invente: deixe essa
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
TXT;
}
