<?php
require __DIR__ . '/app/carregar.php';
require __DIR__ . '/app/prompt_ia.php';
exigir_login();
garantir_modelo_padrao();

$modelos = q('SELECT id, nome, padrao FROM modelos ORDER BY padrao DESC, nome')->fetchAll();
$form = [
    'texto'      => '',
    'turma'      => '',
    'escola'     => config_get('escola_padrao', 'EEFTI Teresinha Cavalcante Dantas'),
    'ano_letivo' => date('Y'),
    'modelo_id'  => (string)(modelo_padrao_id() ?? ''),
];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    foreach ($form as $k => $_) {
        $form[$k] = trim((string)($_POST[$k] ?? ''));
    }
    if (!empty($_FILES['arquivo']['tmp_name']) && is_uploaded_file($_FILES['arquivo']['tmp_name'])) {
        $form['texto'] = (string)file_get_contents($_FILES['arquivo']['tmp_name']);
    }

    try {
        if ($form['texto'] === '') {
            throw new InvalidArgumentException('Cole o JSON ou envie um arquivo .json.');
        }
        [$gerais, $alunos, $avisos] = ler_json($form['texto']);

        // o que foi digitado no formulário vale mais que o JSON
        $turma = $form['turma'] !== '' ? $form['turma'] : (string)($gerais['turma'] ?? '');
        $escola = $form['escola'] !== '' ? $form['escola'] : (string)($gerais['escola'] ?? '');
        $ano = $form['ano_letivo'] !== '' ? $form['ano_letivo'] : (string)($gerais['ano_letivo'] ?? '');
        if ($turma === '') {
            throw new InvalidArgumentException('Informe o nome da turma (no formulário ou no campo "turma" do JSON).');
        }
        $modeloId = (int)$form['modelo_id'] ?: modelo_padrao_id();

        db()->beginTransaction();
        q('INSERT INTO turmas (turma, escola, ano_letivo, modelo_id, usuario_id, json_original, criado_em)
           VALUES (?, ?, ?, ?, ?, ?, ?)',
          [mb_substr($turma, 0, 100), mb_substr($escola, 0, 200), mb_substr($ano, 0, 20), $modeloId,
           $_SESSION['usuario_id'], $form['texto'], agora()]);
        $turmaId = (int)db()->lastInsertId();
        foreach ($alunos as $a) {
            q('INSERT INTO alunos (turma_id, nome, matricula, extras_json) VALUES (?, ?, ?, ?)',
              [$turmaId, mb_substr($a['nome'], 0, 200), mb_substr($a['matricula'], 0, 60),
               json_encode($a['extras'], JSON_UNESCAPED_UNICODE)]);
            salvar_medias((int)db()->lastInsertId(), $a['medias']);
        }
        db()->commit();

        flash(count($alunos) . ' aluno(s) importado(s) para a turma ' . $turma . '.');
        foreach ($avisos as $av) {
            flash($av, 'aviso');
        }
        redirecionar('turma.php?id=' . $turmaId);
    } catch (InvalidArgumentException $e) {
        flash($e->getMessage(), 'erro');
    } catch (Throwable $e) {
        if (db()->inTransaction()) {
            db()->rollBack();
        }
        error_log((string)$e);
        flash('Erro ao salvar no banco de dados. Tente novamente.', 'erro');
    }
}

topo('Importar turma', 'Cole o JSON que a IA gerou a partir dos boletins.'); ?>

<form method="post" enctype="multipart/form-data">
<?= csrf_campo() ?>
<div class="sl-ia">
    <div class="sl-ia-topo">
        <span class="sl-ia-ic"><i class="bi bi-stars"></i></span>
        <div class="sl-ia-tit"><h2>Importar com a IA</h2><p>Os boletins viram médias por disciplina, e o sistema preenche a declaração de cada aluno.</p></div>
        <ol class="sl-ia-passos">
            <li><b>1</b><span><strong>Copie o prompt</strong> e cole na IA com os boletins</span></li>
            <li><b>2</b><span><strong>Cole o JSON</strong> que ela devolver aqui embaixo</span></li>
            <li><b>3</b><span><strong>Confira a turma</strong> e baixe as declarações</span></li>
        </ol>
    </div>
    <div class="sl-ia-corpo">
        <div class="sl-ia-acoes" style="margin:0 0 14px">
            <button type="button" class="btn btn-light" id="copiarPrompt"><i class="bi bi-clipboard"></i><span>Copiar prompt para a IA</span></button>
            <button type="button" class="btn btn-light" data-bs-toggle="collapse" data-bs-target="#verPrompt"><i class="bi bi-eye"></i>Ver prompt</button>
        </div>
        <div class="collapse" id="verPrompt"><pre class="dc-prompt" id="prompt"><?= e(prompt_ia()) ?></pre></div>
        <div class="sl-ia-cola">
            <i class="bi bi-braces"></i>
            <textarea class="form-control sl-ia-texto" name="texto" rows="10" placeholder='{"turma": "9º Ano A", "alunos": [ ... ]}'><?= e($form['texto']) ?></textarea>
        </div>
        <div class="row g-3 mt-1">
            <div class="col-md-6">
                <label class="form-label" for="arquivo">…ou envie o arquivo .json</label>
                <input class="form-control" type="file" id="arquivo" name="arquivo" accept=".json,application/json,text/plain">
            </div>
        </div>
    </div>
</div>

<div class="sl-card">
    <div class="sl-card-cab"><h2><i class="bi bi-building"></i>Dados da turma</h2><small>Se ficar vazio, usa o que veio no JSON.</small></div>
    <div class="sl-card-corpo">
        <div class="row g-3">
            <div class="col-md-3"><label class="form-label" for="turma">Turma</label><input class="form-control" type="text" id="turma" name="turma" value="<?= e($form['turma']) ?>" placeholder="9º Ano A"></div>
            <div class="col-md-2"><label class="form-label" for="ano_letivo">Ano letivo</label><input class="form-control" type="text" id="ano_letivo" name="ano_letivo" value="<?= e($form['ano_letivo']) ?>"></div>
            <div class="col-md-4"><label class="form-label" for="escola">Escola (vai na declaração)</label><input class="form-control" type="text" id="escola" name="escola" value="<?= e($form['escola']) ?>"></div>
            <div class="col-md-3"><label class="form-label" for="modelo_id">Modelo de declaração</label>
                <select class="form-select" id="modelo_id" name="modelo_id">
                <?php foreach ($modelos as $m): ?>
                    <option value="<?= (int)$m['id'] ?>"<?= (string)$m['id'] === $form['modelo_id'] ? ' selected' : '' ?>><?= e($m['nome']) ?></option>
                <?php endforeach; ?>
                </select></div>
        </div>
        <div class="sl-ia-acoes"><button class="btn btn-primary sl-ia-preencher" type="submit"><i class="bi bi-cloud-arrow-up"></i>Importar turma</button></div>
    </div>
</div>
</form>
<script>
document.getElementById('copiarPrompt').addEventListener('click', function () {
    navigator.clipboard.writeText(document.getElementById('prompt').textContent).then(() => {
        this.querySelector('span').textContent = 'Prompt copiado!'; this.querySelector('i').className = 'bi bi-check2';
        setTimeout(() => { this.querySelector('span').textContent = 'Copiar prompt para a IA'; this.querySelector('i').className = 'bi bi-clipboard'; }, 2500);
    });
});
</script>
<?php rodape();
