<?php
require __DIR__ . '/app/carregar.php';
exigir_login();
garantir_modelo_padrao();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $acao = $_POST['acao'] ?? '';
    if ($acao === 'enviar') {
        $f = $_FILES['arquivo'] ?? null;
        $nome = trim((string)($_POST['nome'] ?? ''));
        if (!$f || empty($f['tmp_name']) || !is_uploaded_file($f['tmp_name']) || !str_ends_with(strtolower($f['name']), '.docx')) {
            flash('Envie um arquivo .docx.', 'erro');
        } else {
            $conteudo = file_get_contents($f['tmp_name']);
            try {
                $campos = docx_marcadores($conteudo);
                $st = db()->prepare('INSERT INTO modelos (nome, arquivo, padrao, criado_em) VALUES (?, ?, 0, ?)');
                $st->bindValue(1, mb_substr($nome !== '' ? $nome : $f['name'], 0, 150));
                $st->bindValue(2, $conteudo, PDO::PARAM_LOB);
                $st->bindValue(3, agora());
                $st->execute();
                flash('Modelo enviado. Campos encontrados: ' . ($campos ? implode(', ', $campos) : 'nenhum'));
            } catch (Throwable $e) {
                flash('Arquivo .docx inválido.', 'erro');
            }
        }
    } elseif ($acao === 'padrao') {
        q('UPDATE modelos SET padrao = 0');
        q('UPDATE modelos SET padrao = 1 WHERE id = ?', [(int)$_POST['id']]);
        flash('Modelo padrão alterado.');
    } elseif ($acao === 'excluir') {
        if ((int)q('SELECT COUNT(*) FROM modelos')->fetchColumn() <= 1) {
            flash('É preciso manter pelo menos um modelo.', 'erro');
        } else {
            q('DELETE FROM modelos WHERE id = ?', [(int)$_POST['id']]);
            flash('Modelo excluído.');
        }
    }
    redirecionar('modelos.php');
}

if (isset($_GET['baixar'])) {
    $st = db()->prepare('SELECT nome, arquivo FROM modelos WHERE id = ?');
    $st->execute([(int)$_GET['baixar']]);
    $m = $st->fetch();
    if ($m) {
        $c = is_resource($m['arquivo']) ? stream_get_contents($m['arquivo']) : $m['arquivo'];
        header('Content-Type: application/vnd.openxmlformats-officedocument.wordprocessingml.document');
        header('Content-Disposition: attachment; filename="modelo_' . nome_arquivo($m['nome']) . '.docx"');
        echo $c;
        exit;
    }
}

$modelos = q('SELECT id, nome, padrao, criado_em FROM modelos ORDER BY padrao DESC, nome')->fetchAll();
topo('Modelos de declaração', 'O arquivo Word usado para gerar as declarações.'); ?>
<div class="sl-card sl-lista">
    <div class="sl-card-cab"><h2><i class="bi bi-file-earmark-word"></i>Modelos cadastrados</h2><small><?= count($modelos) ?> modelo(s)</small></div>
    <div class="sl-tab-rolar">
    <table class="sl-tab cartoes">
        <thead><tr><th>Modelo</th><th>Enviado em</th><th class="num">Ações</th></tr></thead>
        <tbody>
        <?php foreach ($modelos as $m): ?>
            <tr>
                <td><b class="text-body"><?= e($m['nome']) ?></b> <?= $m['padrao'] ? '<span class="sl-selo ok"><i class="bi bi-star-fill"></i>padrão</span>' : '' ?></td>
                <td data-c="Enviado"><?= e(date('d/m/Y H:i', strtotime($m['criado_em']))) ?></td>
                <td class="num" style="white-space:nowrap">
                    <a class="sl-acao" href="modelos.php?baixar=<?= (int)$m['id'] ?>" title="Baixar .docx"><i class="bi bi-download"></i></a>
                    <?php if (!$m['padrao']): ?>
                    <form method="post" class="d-inline"><?= csrf_campo() ?><input type="hidden" name="acao" value="padrao"><input type="hidden" name="id" value="<?= (int)$m['id'] ?>"><button class="sl-acao" title="Tornar padrão"><i class="bi bi-star"></i></button></form>
                    <form method="post" class="d-inline"><?= csrf_campo() ?><input type="hidden" name="acao" value="excluir"><input type="hidden" name="id" value="<?= (int)$m['id'] ?>"><button class="sl-acao perigo" title="Excluir" data-confirmar="O modelo <?= e($m['nome']) ?> será apagado." data-titulo="Excluir modelo?"><i class="bi bi-trash3"></i></button></form>
                    <?php endif; ?>
                </td>
            </tr>
        <?php endforeach; ?>
        </tbody>
    </table>
    </div>
</div>
<form method="post" enctype="multipart/form-data" class="sl-card">
    <?= csrf_campo() ?><input type="hidden" name="acao" value="enviar">
    <div class="sl-card-cab"><h2><i class="bi bi-cloud-arrow-up"></i>Enviar novo modelo (.docx)</h2></div>
    <div class="sl-card-corpo">
        <div class="sl-aviso"><i class="bi bi-lightbulb-fill"></i><span>Baixe o modelo atual, edite no Word e mantenha os campos entre chaves duplas. Eles são trocados pelos dados de cada aluno.</span></div>
        <p class="mb-3"><?php foreach (array_merge(['nome', 'matricula', 'escola', 'turma', 'ano_letivo', 'data', 'data_extenso', 'media_geral'], array_keys(DISCIPLINAS)) as $c): ?><code class="me-1 d-inline-block mb-1">{{<?= e($c) ?>}}</code><?php endforeach; ?></p>
        <div class="row g-3">
            <div class="col-md-5"><label class="form-label">Nome do modelo</label><input class="form-control" type="text" name="nome" maxlength="150" placeholder="Ex.: Declaração 9º ano 2027"></div>
            <div class="col-md-5"><label class="form-label">Arquivo</label><input class="form-control" type="file" name="arquivo" accept=".docx" required></div>
            <div class="col-md-2 d-flex align-items-end"><button class="btn btn-primary w-100" type="submit"><i class="bi bi-upload"></i>Enviar</button></div>
        </div>
    </div>
</form>
<?php rodape();
