# Sistema de Declarações — EEFTI Teresinha Cavalcante Dantas

Aplicação web (PHP + MySQL) que recebe um JSON com as médias dos alunos de uma turma e preenche
automaticamente o modelo de declaração (.docx) da escola, um aluno por página.

## Instalação na Hostinger

1. **Banco:** hPanel → Bancos de dados → crie um banco MySQL. Abra o phpMyAdmin, aba **SQL**, cole o conteúdo de `database.sql` e execute.
2. **Secrets do GitHub** (Settings → Secrets and variables → Actions):
   `FTP_SERVER`, `FTP_USERNAME`, `FTP_PASSWORD`, `FTP_PORT`, `FTP_SERVER_DIR`, `DB_HOST`, `DB_NAME`, `DB_USER`, `DB_PASS`.
3. Cada push na branch `main` publica o site via FTP (o `app/config.php` é criado a partir dos secrets).
4. Acesse o site: na primeira vez aparece a tela **Primeiro acesso** para criar o administrador. Faça isso logo após o deploy.

## Uso

1. Em **Importar JSON**, copie o prompt e cole na IA junto com os boletins.
2. Cole o JSON devolvido (formato em `exemplo.json`) e importe.
3. Confira a turma (traços vermelhos = dado faltando; clique em Editar).
4. Baixe as declarações: um único Word com todos os alunos ou um .zip com um arquivo por aluno.

## Modelo

O modelo fica em `modelos/modelo_padrao.docx` e é copiado para o banco no primeiro uso.
Campos disponíveis: `{{nome}}`, `{{matricula}}`, `{{escola}}`, `{{turma}}`, `{{ano_letivo}}`, `{{data}}`,
`{{data_extenso}}`, `{{media_geral}}` e um por disciplina (`{{lingua_portuguesa}}`, `{{arte}}`, `{{educacao_fisica}}`,
`{{lingua_inglesa}}`, `{{matematica}}`, `{{ciencias}}`, `{{historia}}`, `{{geografia}}`, `{{ensino_religioso}}`).
Para mudar o layout, baixe o modelo em **Modelos**, edite no Word mantendo os campos e envie de novo.
