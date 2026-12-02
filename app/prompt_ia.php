<?php
/** Texto para colar na IA junto com os boletins. */
function prompt_ia(): string
{
    $lista = implode(', ', DISCIPLINAS);
    return <<<TXT
Vou enviar os boletins dos alunos de uma turma do 9º ano. Para CADA aluno, calcule a média aritmética
das notas de cada disciplina até o último bimestre lançado (some as notas dos bimestres e divida pela
quantidade de bimestres com nota). Arredonde para 1 casa decimal.

Disciplinas: {$lista}.

Responda SOMENTE com um JSON válido, sem nenhum texto antes ou depois, exatamente neste formato:

{
  "turma": "9º Ano A",
  "ano_letivo": "2026",
  "alunos": [
    {
      "nome": "NOME COMPLETO DO ALUNO",
      "matricula": "número da matrícula SIGE, se houver no boletim",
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

Use ponto como separador decimal. Não invente notas: se faltar alguma disciplina no boletim, deixe-a fora de "medias".
TXT;
}
