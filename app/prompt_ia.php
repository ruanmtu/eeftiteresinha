<?php
/** Texto para colar na IA junto com os boletins. */
function prompt_ia(): string
{
    $lista = implode(', ', DISCIPLINAS);
    return <<<TXT
Vou enviar os boletins dos alunos de uma turma do 9º ano do Ensino Fundamental.

TAREFA
Para CADA aluno, extraia as notas de cada disciplina em todos os bimestres já lançados e calcule a
MÉDIA ARITMÉTICA da disciplina (soma das notas dos bimestres ÷ quantidade de bimestres com nota).
Arredonde para 1 casa decimal.

DISCIPLINAS (use exatamente estes nomes):
{$lista}

REGRAS
- Copie o nome do aluno exatamente como está no boletim, completo.
- "matricula" é o número de matrícula SIGE do boletim. Se não houver, deixe "".
- Bimestre sem nota (em branco, "-", "SN") NÃO entra na conta e NÃO conta como zero.
- Se uma disciplina não tiver nenhuma nota, deixe-a FORA de "medias". Nunca invente notas.
- Use ponto como separador decimal (8.5, não 8,5).
- Se alguma nota estiver ilegível, NÃO chute: avise depois do JSON quais alunos/disciplinas ficaram de fora.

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
        "Língua Portuguesa": 8.5,
        "Arte": 9.0,
        "Educação Física": 9.5,
        "Língua Inglesa": 7.8,
        "Matemática": 7.0,
        "Ciências": 8.2,
        "História": 8.0,
        "Geografia": 7.6,
        "Ensino Religioso": 9.0
      }
    }
  ]
}

Inclua TODOS os alunos dos boletins enviados, um objeto por aluno, na mesma ordem.
TXT;
}
