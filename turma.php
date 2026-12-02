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
            q('UPDATE turmas SET turma = ?, escola = ?, ano_letivo = ?, modelo_id = ? WHERE id = ?', [
                mb_substr($nome, 0, 100),
                mb_substr(trim((string)($_POST['escola'] ?? '')), 0, 200),
                mb_substr(trim((string)($_POST['ano_letivo'] ?? '')), 0, 20),
                (int)($_POST['modelo_id'] ?? 0) ?: modelo_padrao_id(),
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
$modelos = q('SELECT id, nome FROM modelos ORDER BY padrao DESC, nome')->fetchAll();
$minima = (float)str_replace(',', '.', config_get('media_minima', '6'));

topo($turma['turma']); ?>
<div class="acoes" style="justify-content:space-between;margin-top:0;margin-bottom:16px">
  <h1 style="margin:0"><?= e($turma['turma']) ?> <span class="suave"><?= e($turma['ano_letivo']) ?> · <?= count($alunos) ?> aluno(s)</span></h1>
  <a href="index.php">← Turmas</a>
</div>

<form method="get" action="baixar.php" class="cartao">
  <h2>Gerar declarações</h2>
  <input type="hidden" name="turma" value="<?= $id ?>">
  <div class="grade">
    <div>
      <label for="data">Data da declaração</label>
      <input type="date" id="data" name="data" value="<?= date('Y-m-d') ?>">
    </div>
  </div>
  <div class="acoes">
    <button class="botao" type="submit">Baixar todas (1 arquivo Word, 1 por página)</button>
    <button class="botao secundario" type="submit" name="zip" value="1">Baixar todas separadas (.zip)</button>
  </div>
</form>

<div class="rolagem" style="margin-bottom:20px">
<table>
  <thead>
    <tr>
      <th>Aluno</th><th>Matrícula SIGE</th>
      <?php foreach (DISCIPLINAS as $nome): ?><th class="num" title="<?= e($nome) ?>"><?= e(mb_substr($nome, 0, 12)) ?></th><?php endforeach; ?>
      <th></th>
    </tr>
  </thead>
  <tbody>
  <?php foreach ($alunos as $a): $m = medias_do_aluno((int)$a['id']); ?>
    <tr>
      <td><strong><?= e($a['nome']) ?></strong></td>
      <td><?= $a['matricula'] !== '' ? e($a['matricula']) : '<span class="falta" title="Sem matrícula">—</span>' ?></td>
      <?php foreach (DISCIPLINAS as $k => $_): ?>
        <td class="num">
          <?php if (!isset($m[$k])): ?><span class="falta" title="Sem média">—</span>
          <?php else: ?><span class="<?= $m[$k] < $minima ? 'baixa' : '' ?>"><?= e(formatar_nota($m[$k])) ?></span><?php endif; ?>
        </td>
      <?php endforeach; ?>
      <td class="num">
        <a class="botao peq secundario" href="aluno.php?id=<?= (int)$a['id'] ?>">Editar</a>
        <a class="botao peq" href="baixar.php?aluno=<?= (int)$a['id'] ?>">Declaração</a>
      </td>
    </tr>
  <?php endforeach; ?>
  </tbody>
</table>
</div>
<p class="suave">Traço vermelho = dado faltando (clique em Editar para completar). Notas em vermelho estão abaixo de <?= e(formatar_nota($minima)) ?>.</p>

<form method="post" class="cartao">
  <?= csrf_campo() ?>
  <input type="hidden" name="acao" value="editar">
  <h2>Dados da turma</h2>
  <div class="grade">
    <div><label>Turma</label><input type="text" name="turma" value="<?= e($turma['turma']) ?>" required></div>
    <div><label>Ano letivo</label><input type="text" name="ano_letivo" value="<?= e($turma['ano_letivo']) ?>"></div>
    <div><label>Escola</label><input type="text" name="escola" value="<?= e($turma['escola']) ?>"></div>
    <div><label>Modelo</label>
      <select name="modelo_id">
        <?php foreach ($modelos as $mo): ?>
          <option value="<?= (int)$mo['id'] ?>"<?= (int)$mo['id'] === (int)$turma['modelo_id'] ? ' selected' : '' ?>><?= e($mo['nome']) ?></option>
        <?php endforeach; ?>
      </select>
    </div>
  </div>
  <div class="acoes"><button class="botao" type="submit">Salvar</button></div>
</form>

<form method="post" class="cartao" onsubmit="return confirm('Excluir esta turma e todos os alunos dela? Não dá para desfazer.')">
  <?= csrf_campo() ?>
  <input type="hidden" name="acao" value="excluir">
  <h2>Excluir turma</h2>
  <p class="suave">Remove a turma, os alunos e as médias do banco de dados.</p>
  <button class="botao perigo" type="submit">Excluir turma</button>
</form>
<?php rodape();
