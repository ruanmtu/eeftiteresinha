<?php
require __DIR__ . '/app/carregar.php';
exigir_login();

$turmas = q(
    'SELECT t.id, t.turma, t.escola, t.ano_letivo, t.criado_em, COUNT(a.id) AS qtd
       FROM turmas t
       LEFT JOIN alunos a ON a.turma_id = t.id
      GROUP BY t.id, t.turma, t.escola, t.ano_letivo, t.criado_em
      ORDER BY t.id DESC'
)->fetchAll();

$totAlunos = (int)q('SELECT COUNT(*) FROM alunos')->fetchColumn();
$semMatricula = (int)q("SELECT COUNT(*) FROM alunos WHERE matricula = ''")->fetchColumn();
$ultima = $turmas[0]['criado_em'] ?? null;

topo('Turmas', 'Turmas importadas e declarações prontas para baixar.',
     '<a class="btn btn-primary" href="importar.php"><i class="bi bi-file-earmark-text"></i>Gerar Declarações</a>'); ?>

<div class="sl-kpis">
    <a class="sl-kpi" href="index.php"><span class="sl-kpi-ic"><i class="bi bi-collection"></i></span><div><small>Turmas</small><b><?= count($turmas) ?></b><em>importadas no sistema</em></div></a>
    <div class="sl-kpi azul"><span class="sl-kpi-ic"><i class="bi bi-people"></i></span><div><small>Alunos</small><b><?= $totAlunos ?></b><em>com declaração disponível</em></div></div>
    <div class="sl-kpi <?= $semMatricula ? 'vermelho' : 'cinza' ?>"><span class="sl-kpi-ic"><i class="bi bi-person-exclamation"></i></span><div><small>Sem matrícula SIGE</small><b><?= $semMatricula ?></b><em>confira antes de imprimir</em></div></div>
    <a class="sl-kpi laranja" href="importar.php"><span class="sl-kpi-ic"><i class="bi bi-clock-history"></i></span><div><small>Última importação</small><b><?= $ultima ? e(date('d/m', strtotime($ultima))) : '—' ?></b><em><?= $ultima ? e(date('Y · H:i', strtotime($ultima))) : 'nenhuma ainda' ?></em></div></a>
</div>

<div class="sl-card sl-lista">
    <div class="sl-card-cab"><h2><i class="bi bi-collection"></i>Turmas importadas</h2><small><?= count($turmas) ?> turma(s)</small></div>
    <?php if (!$turmas): ?>
        <div class="sl-vazio"><i class="bi bi-inbox"></i><b>Nenhuma turma ainda</b>Importe o JSON gerado pela IA a partir dos boletins.<br><br>
            <a class="btn btn-primary" href="importar.php"><i class="bi bi-file-earmark-text"></i>Gerar as primeiras declarações</a></div>
    <?php else: ?>
    <div class="sl-tab-rolar">
    <table class="sl-tab cartoes">
        <thead><tr><th>Turma</th><th>Escola</th><th>Ano letivo</th><th class="num">Alunos</th><th>Importada em</th><th class="num">Ações</th></tr></thead>
        <tbody>
        <?php foreach ($turmas as $t): ?>
            <tr>
                <td><a class="sl-nome" href="turma.php?id=<?= (int)$t['id'] ?>"><?= e($t['turma']) ?></a></td>
                <td data-c="Escola"><?= e($t['escola']) ?></td>
                <td data-c="Ano"><span class="sl-selo"><?= e($t['ano_letivo']) ?></span></td>
                <td class="num" data-c="Alunos"><span class="sl-num"><?= (int)$t['qtd'] ?></span></td>
                <td data-c="Importada"><?= e(date('d/m/Y H:i', strtotime($t['criado_em']))) ?></td>
                <td class="num">
                    <a class="sl-acao" href="turma.php?id=<?= (int)$t['id'] ?>" title="Abrir turma"><i class="bi bi-eye"></i></a>
                    <a class="sl-imprimir" href="declaracao.php?turma=<?= (int)$t['id'] ?>" target="_blank" rel="noopener" title="Abrir declarações em PDF"><i class="bi bi-file-earmark-pdf"></i></a>
                    <a class="sl-imprimir" href="baixar.php?turma=<?= (int)$t['id'] ?>" title="Baixar declarações em Word"><i class="bi bi-file-earmark-word"></i></a>
                </td>
            </tr>
        <?php endforeach; ?>
        </tbody>
    </table>
    </div>
    <?php endif; ?>
</div>
<?php rodape();
