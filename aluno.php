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
$turma = q('SELECT turma FROM turmas WHERE id = ?', [$turmaId])->fetchColumn();
topo('Editar aluno', (string)$turma,
     '<a class="btn btn-light" href="turma.php?id=' . $turmaId . '"><i class="bi bi-arrow-left"></i>Voltar para a turma</a>'
   . '<a class="btn btn-primary" href="declaracao.php?aluno=' . $id . '" target="_blank" rel="noopener"><i class="bi bi-file-earmark-pdf"></i>PDF</a>'
   . '<a class="btn btn-primary" href="baixar.php?aluno=' . $id . '"><i class="bi bi-file-earmark-word"></i>Word</a>'); ?>
<form method="post">
<?= csrf_campo() ?>
<div class="sl-card">
    <div class="sl-card-cab"><h2><i class="bi bi-person"></i>Dados do aluno</h2></div>
    <div class="sl-card-corpo">
        <div class="row g-3">
            <div class="col-md-8"><label class="form-label">Nome completo</label><input class="form-control" type="text" name="nome" value="<?= e($aluno['nome']) ?>" required></div>
            <div class="col-md-4"><label class="form-label">Matrícula SIGE</label><input class="form-control" type="text" name="matricula" value="<?= e($aluno['matricula']) ?>"></div>
        </div>
    </div>
</div>
<div class="sl-card">
    <div class="sl-card-cab"><h2><i class="bi bi-journal-check"></i>Médias por disciplina</h2><small>Média aritmética até o último bimestre. Use vírgula ou ponto.</small></div>
    <div class="sl-card-corpo">
        <table class="sl-notas">
            <thead><tr><th>Disciplina</th><th>Média</th></tr></thead>
            <tbody>
            <?php foreach (DISCIPLINAS as $k => $rotulo): ?>
                <tr>
                    <td><b style="padding-left:6px"><?= e($rotulo) ?></b></td>
                    <td><input class="form-control nota<?= isset($medias[$k]) ? '' : ' sl-digitar' ?>" type="text" inputmode="decimal" name="media[<?= e($k) ?>]" value="<?= isset($medias[$k]) ? e(formatar_nota($medias[$k])) : '' ?>" placeholder="falta" aria-label="Média de <?= e($rotulo) ?>"></td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</div>
<div class="sl-salvar">
    <button class="btn btn-perigo" type="submit" name="acao" value="excluir" formnovalidate data-confirmar="<?= e($aluno['nome']) ?> será removido(a) da turma." data-titulo="Remover aluno?" data-botao="Remover"><i class="bi bi-trash3"></i>Remover aluno</button>
    <button class="btn btn-primary" type="submit"><i class="bi bi-check2"></i>Salvar</button>
</div>
</form>
<?php rodape();
