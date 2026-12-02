<?php
require __DIR__ . '/app/carregar.php';
exigir_login();

$turmas = q(
    'SELECT t.*, m.nome AS modelo_nome, COUNT(a.id) AS qtd
       FROM turmas t
       LEFT JOIN alunos a ON a.turma_id = t.id
       LEFT JOIN modelos m ON m.id = t.modelo_id
      GROUP BY t.id, t.turma, t.escola, t.ano_letivo, t.modelo_id, t.usuario_id, t.json_original, t.criado_em, m.nome
      ORDER BY t.id DESC'
)->fetchAll();

topo('Turmas'); ?>
<div class="acoes" style="justify-content:space-between;margin-top:0;margin-bottom:16px">
  <h1 style="margin:0">Turmas importadas</h1>
  <a class="botao" href="importar.php">+ Importar JSON</a>
</div>

<?php if (!$turmas): ?>
  <div class="cartao vazio">
    Nenhuma turma ainda.<br><br>
    <a class="botao" href="importar.php">Importar o primeiro JSON</a>
  </div>
<?php else: ?>
<div class="rolagem">
<table>
  <thead><tr><th>Turma</th><th>Escola</th><th>Ano letivo</th><th class="num">Alunos</th><th>Importada em</th><th></th></tr></thead>
  <tbody>
  <?php foreach ($turmas as $t): ?>
    <tr>
      <td><a href="turma.php?id=<?= (int)$t['id'] ?>"><strong><?= e($t['turma']) ?></strong></a></td>
      <td><?= e($t['escola']) ?></td>
      <td><?= e($t['ano_letivo']) ?></td>
      <td class="num"><?= (int)$t['qtd'] ?></td>
      <td class="suave"><?= e(date('d/m/Y H:i', strtotime($t['criado_em']))) ?></td>
      <td class="num">
        <a class="botao peq secundario" href="turma.php?id=<?= (int)$t['id'] ?>">Abrir</a>
        <a class="botao peq" href="baixar.php?turma=<?= (int)$t['id'] ?>">Baixar declarações</a>
      </td>
    </tr>
  <?php endforeach; ?>
  </tbody>
</table>
</div>
<?php endif;
rodape();
