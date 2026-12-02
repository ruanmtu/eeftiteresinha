<?php
require __DIR__ . '/app/carregar.php';
exigir_login();

$id = (int)($_GET['id'] ?? 0);
$aluno = q('SELECT * FROM alunos WHERE id = ?', [$id])->fetch();
if (!$aluno) {
    http_response_code(404);
    exit('Aluno não encontrado.');
}
$turmaId = (int)$aluno['turma_id'];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (($_POST['acao'] ?? '') === 'excluir') {
        q('DELETE FROM alunos WHERE id = ?', [$id]);
        flash($aluno['nome'] . ' removido(a) da turma.');
        redirecionar('turma.php?id=' . $turmaId);
    }
    $nome = trim((string)($_POST['nome'] ?? ''));
    $medias = [];
    $erros = [];
    foreach (DISCIPLINAS as $k => $rotulo) {
        $bruto = trim((string)($_POST['media'][$k] ?? ''));
        if ($bruto === '') {
            continue;
        }
        $v = converter_nota($bruto);
        if ($v === null || $v < 0 || $v > 10) {
            $erros[] = "Média de $rotulo inválida.";
        } else {
            $medias[$k] = $v;
        }
    }
    // mantém disciplinas extras que vieram do JSON
    foreach (medias_do_aluno($id) as $k => $v) {
        if (!isset(DISCIPLINAS[$k])) {
            $medias[$k] = $v;
        }
    }
    if ($nome === '') {
        $erros[] = 'O nome não pode ficar vazio.';
    }
    if ($erros) {
        foreach ($erros as $er) {
            flash($er, 'erro');
        }
        redirecionar('aluno.php?id=' . $id);
    }
    db()->beginTransaction();
    q('UPDATE alunos SET nome = ?, matricula = ? WHERE id = ?',
      [mb_substr($nome, 0, 200), mb_substr(trim((string)($_POST['matricula'] ?? '')), 0, 60), $id]);
    salvar_medias($id, $medias);
    db()->commit();
    flash('Dados de ' . $nome . ' salvos.');
    redirecionar('turma.php?id=' . $turmaId);
}

$medias = medias_do_aluno($id);
topo($aluno['nome']); ?>
<div class="acoes" style="justify-content:space-between;margin-top:0;margin-bottom:16px">
  <h1 style="margin:0">Editar aluno</h1>
  <a href="turma.php?id=<?= $turmaId ?>">← Voltar para a turma</a>
</div>
<form method="post" class="cartao">
  <?= csrf_campo() ?>
  <div class="grade">
    <div style="grid-column: span 2"><label>Nome completo</label><input type="text" name="nome" value="<?= e($aluno['nome']) ?>" required></div>
    <div><label>Matrícula SIGE</label><input type="text" name="matricula" value="<?= e($aluno['matricula']) ?>"></div>
  </div>
  <h2 style="margin-top:20px">Médias</h2>
  <div class="grade">
    <?php foreach (DISCIPLINAS as $k => $rotulo): ?>
      <div>
        <label for="m_<?= e($k) ?>"><?= e($rotulo) ?></label>
        <input type="text" inputmode="decimal" id="m_<?= e($k) ?>" name="media[<?= e($k) ?>]"
               value="<?= isset($medias[$k]) ? e(formatar_nota($medias[$k])) : '' ?>" placeholder="ex.: 8,5">
      </div>
    <?php endforeach; ?>
  </div>
  <div class="acoes">
    <button class="botao" type="submit">Salvar</button>
    <a class="botao secundario" href="baixar.php?aluno=<?= $id ?>">Baixar declaração</a>
  </div>
</form>
<form method="post" class="cartao" onsubmit="return confirm('Remover este aluno da turma?')">
  <?= csrf_campo() ?>
  <input type="hidden" name="acao" value="excluir">
  <button class="botao perigo peq" type="submit">Remover aluno</button>
</form>
<?php rodape();
