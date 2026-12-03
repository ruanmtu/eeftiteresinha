<?php
require __DIR__ . '/app/carregar.php';
exigir_login();

$id = (int)($_GET['id'] ?? 0);
$turma = q('SELECT * FROM turmas WHERE id = ?', [$id])->fetch();
if (!$turma) {
    http_response_code(404);
    exit('Turma não encontrada.');
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $acao = $_POST['acao'] ?? '';
    if ($acao === 'editar') {
        $nome = trim((string)($_POST['turma'] ?? ''));
        if ($nome === '') {
            flash('O nome da turma não pode ficar vazio.', 'erro');
        } else {
            q('UPDATE turmas SET turma = ?, escola = ?, ano_letivo = ? WHERE id = ?', [
                mb_substr($nome, 0, 100),
                mb_substr(trim((string)($_POST['escola'] ?? '')), 0, 200),
                mb_substr(trim((string)($_POST['ano_letivo'] ?? '')), 0, 20),
                $id,
            ]);
            flash('Dados da turma atualizados.');
        }
        redirecionar('turma.php?id=' . $id);
    }
    if ($acao === 'excluir') {
        q('DELETE FROM turmas WHERE id = ?', [$id]);
        flash('Turma "' . $turma['turma'] . '" excluída.');
        redirecionar('index.php');
    }
}

$alunos = q('SELECT * FROM alunos WHERE turma_id = ? ORDER BY nome', [$id])->fetchAll();
$minima = (float)str_replace(',', '.', config_get('media_minima', '6'));

$faltas = 0;
foreach ($alunos as $a) {
    $m = medias_do_aluno((int)$a['id']);
    if ($a['matricula'] === '' || count(array_intersect_key($m, DISCIPLINAS)) < count(DISCIPLINAS)) $faltas++;
}
topo($turma['turma'], trim($turma['escola'] . ' · ' . $turma['ano_letivo'] . ' · ' . count($alunos) . ' aluno(s)', ' ·'),
     '<a class="btn btn-light" href="index.php"><i class="bi bi-arrow-left"></i>Turmas</a>'); ?>

<form method="get" action="baixar.php" class="sl-gerar2">
    <input type="hidden" name="turma" value="<?= $id ?>">
    <div class="sl-gerar2-topo">
        <span class="sl-gerar2-ic"><i class="bi bi-file-earmark-word"></i></span>
        <div><h2>Gerar declarações</h2><p>No modelo da escola, uma por página. O PDF abre numa nova guia: é só apertar Ctrl+P para imprimir.</p></div>
    </div>
    <div class="sl-gerar2-corpo">
        <?php if ($faltas): ?><div class="sl-aviso atencao"><i class="bi bi-exclamation-triangle-fill"></i><span><b><?= $faltas ?> aluno(s)</b> com matrícula ou média faltando (traço vermelho na tabela). Complete em Editar antes de imprimir.</span></div><?php endif; ?>
        <div class="sl-gerar2-grade">
            <div class="g-data"><label class="form-label" for="data"><i class="bi bi-calendar3"></i>Data da declaração</label><input class="form-control" type="date" id="data" name="data" value="<?= date('Y-m-d') ?>"></div>
        </div>
        <div class="sl-gerar2-acoes">
            <button class="btn btn-primary sl-gerar2-btn" type="submit" formaction="declaracao.php" formtarget="_blank"><i class="bi bi-file-earmark-pdf"></i>Abrir PDF</button>
            <button class="btn btn-primary sl-gerar2-btn" type="submit"><i class="bi bi-file-earmark-word"></i>Baixar Word</button>
            <button class="btn btn-light sl-gerar2-btn" style="box-shadow:none!important" type="submit" name="zip" value="1"><i class="bi bi-file-zip"></i>Word separado (.zip)</button>
        </div>
    </div>
</form>

<div class="row g-3 mb-4 dc-par">
<div class="col-lg-6">
<form method="post" class="sl-card h-100 mb-0">
    <?= csrf_campo() ?><input type="hidden" name="acao" value="editar">
    <div class="sl-card-cab"><h2><i class="bi bi-building"></i>Dados da turma</h2></div>
    <div class="sl-card-corpo">
        <div class="row g-3">
            <div class="col-md-6"><label class="form-label">Turma</label><input class="form-control" type="text" name="turma" value="<?= e($turma['turma']) ?>" required></div>
            <div class="col-md-6"><label class="form-label">Ano letivo</label><input class="form-control" type="text" name="ano_letivo" value="<?= e($turma['ano_letivo']) ?>"></div>
            <div class="col-12"><label class="form-label">Escola</label><input class="form-control" type="text" name="escola" value="<?= e($turma['escola']) ?>"></div>
        </div>
        <div class="dc-card-pe"><button class="btn btn-primary" type="submit"><i class="bi bi-check2"></i>Salvar</button></div>
    </div>
</form>
</div>
<div class="col-lg-6">
<form method="post" class="sl-card h-100 mb-0">
    <?= csrf_campo() ?><input type="hidden" name="acao" value="excluir">
    <div class="sl-card-cab"><h2><i class="bi bi-trash3" style="background:var(--vermelho-claro);color:var(--vermelho)"></i>Excluir turma</h2></div>
    <div class="sl-card-corpo">
        <p class="text-secondary" style="font-size:.9rem">Remove a turma <b class="text-body"><?= e($turma['turma']) ?></b>, os <?= count($alunos) ?> aluno(s) e todas as médias do banco de dados. As declarações já baixadas não são afetadas.</p>
        <div class="sl-aviso erro"><i class="bi bi-exclamation-octagon-fill"></i><span>Essa ação não pode ser desfeita.</span></div>
        <div class="dc-card-pe"><button class="btn btn-perigo" type="submit" data-confirmar="A turma <?= e($turma['turma']) ?> e todos os alunos dela serão apagados. Não dá para desfazer." data-titulo="Excluir turma?"><i class="bi bi-trash3"></i>Excluir turma</button></div>
    </div>
</form>
</div>
</div>
<div class="sl-card sl-lista">
    <div class="sl-card-cab dc-cab-busca">
        <h2><i class="bi bi-people"></i>Alunos e médias</h2>
        <div class="dc-busca"><i class="bi bi-search"></i><input class="form-control" type="search" id="buscaAluno" placeholder="Procurar aluno pelo nome ou matrícula…" aria-label="Procurar aluno" autocomplete="off"></div>
        <small id="contaAlunos"><?= count($alunos) ?> aluno(s)</small>
    </div>
    <div class="sl-tab-rolar">
    <table class="sl-tab dc-medias">
        <thead><tr><th>Aluno</th><th>Matrícula SIGE</th>
            <?php foreach (DISCIPLINAS as $nome): ?><th class="num" title="<?= e($nome) ?>"><?= e(abrev_disciplina($nome)) ?></th><?php endforeach; ?>
            <th class="num">Ações</th></tr></thead>
        <tbody>
        <?php foreach ($alunos as $a): $m = medias_do_aluno((int)$a['id']); ?>
            <tr data-busca="<?= e(mb_strtolower($a['nome'] . ' ' . $a['matricula'])) ?>">
                <td><a class="dc-nome" href="aluno.php?id=<?= (int)$a['id'] ?>"><?= e($a['nome']) ?></a></td>
                <td><?= $a['matricula'] !== '' ? '<span class="sl-insc-tag">' . e($a['matricula']) . '</span>' : '<span class="dc-falta" title="Sem matrícula">—</span>' ?></td>
                <?php foreach (DISCIPLINAS as $k => $nome): ?>
                    <td class="num"><?php if (!isset($m[$k])): ?><span class="dc-falta" title="Sem média em <?= e($nome) ?>">—</span><?php else: ?><span class="sl-media<?= $m[$k] < $minima ? ' dc-baixa' : '' ?>"><?= e(formatar_nota($m[$k])) ?></span><?php endif; ?></td>
                <?php endforeach; ?>
                <td class="num" style="white-space:nowrap">
                    <a class="sl-acao" href="aluno.php?id=<?= (int)$a['id'] ?>" title="Editar"><i class="bi bi-pencil"></i></a>
                    <a class="sl-imprimir" href="declaracao.php?aluno=<?= (int)$a['id'] ?>" target="_blank" rel="noopener" title="Abrir PDF"><i class="bi bi-file-earmark-pdf"></i></a>
                    <a class="sl-imprimir" href="baixar.php?aluno=<?= (int)$a['id'] ?>" title="Baixar Word"><i class="bi bi-file-earmark-word"></i></a>
                </td>
            </tr>
        <?php endforeach; ?>
            <tr id="nenhumAluno" hidden><td colspan="<?= count(DISCIPLINAS) + 3 ?>" class="text-center text-secondary py-4"><i class="bi bi-search me-1"></i>Nenhum aluno encontrado.</td></tr>
        </tbody>
    </table>
    </div>
</div>

<script>
(() => {
  const b = document.getElementById('buscaAluno'); if (!b) return;
  const sa = t => t.normalize('NFD').replace(/[\u0300-\u036f]/g, '').toLowerCase().trim();
  const linhas = [...document.querySelectorAll('tr[data-busca]')], conta = document.getElementById('contaAlunos'), nada = document.getElementById('nenhumAluno');
  b.addEventListener('input', () => {
    const q = sa(b.value); let n = 0;
    linhas.forEach(tr => { const ok = !q || sa(tr.dataset.busca).includes(q); tr.hidden = !ok; if (ok) n++; });
    nada.hidden = n > 0; conta.textContent = q ? n + ' de ' + linhas.length + ' aluno(s)' : linhas.length + ' aluno(s)';
  });
})();
</script>
<?php rodape();
