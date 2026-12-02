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

## Declarações

- **PDF:** botão "Baixar PDF" (turma inteira ou um aluno). O PDF é montado no navegador, em A4, igual ao modelo do Word.
- **Word:** um arquivo com todos os alunos (um por página) ou um .zip com um arquivo por aluno.
- **Imprimir:** "Ver e imprimir" abre as folhas na tela; use Ctrl+P (margens: nenhuma).

## Modelo

Há um modelo único: `modelos/modelo_padrao.docx`. Para mudar o texto, edite esse arquivo no Word mantendo os campos
`{{nome}}`, `{{matricula}}`, `{{escola}}`, `{{data_extenso}}` e um por disciplina (`{{lingua_portuguesa}}`, `{{arte}}`,
`{{educacao_fisica}}`, `{{lingua_inglesa}}`, `{{matematica}}`, `{{ciencias}}`, `{{historia}}`, `{{geografia}}`,
`{{ensino_religioso}}`). A versão em PDF fica em `declaracao.php` e precisa ser ajustada junto.

## Usuários

Em **Usuários**: criar (com a senha que você definir), editar o e-mail/usuário e a senha, e excluir.
