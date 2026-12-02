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

topo('Importar JSON'); ?>
<h1>Importar notas da turma</h1>

<div class="cartao">
  <details>
    <summary>1. Prompt para a IA (copie e cole junto com os boletins)</summary>
    <pre id="prompt"><?= e(prompt_ia()) ?></pre>
    <button type="button" class="botao peq secundario" onclick="navigator.clipboard.writeText(document.getElementById('prompt').innerText);this.textContent='Copiado!'">Copiar prompt</button>
  </details>
</div>

<form method="post" enctype="multipart/form-data" class="cartao">
  <?= csrf_campo() ?>
  <h2>2. Cole o JSON que a IA devolveu</h2>
  <textarea name="texto" placeholder='{"turma": "9º Ano A", "alunos": [ ... ]}'><?= e($form['texto']) ?></textarea>
  <label for="arquivo">…ou envie o arquivo .json</label>
  <input type="file" id="arquivo" name="arquivo" accept=".json,application/json,text/plain">

  <div class="grade">
    <div>
      <label for="turma">Turma <span class="suave">(se vazio, usa o do JSON)</span></label>
      <input type="text" id="turma" name="turma" value="<?= e($form['turma']) ?>" placeholder="9º Ano A">
    </div>
    <div>
      <label for="ano_letivo">Ano letivo</label>
      <input type="text" id="ano_letivo" name="ano_letivo" value="<?= e($form['ano_letivo']) ?>">
    </div>
    <div>
      <label for="escola">Escola (vai na declaração)</label>
      <input type="text" id="escola" name="escola" value="<?= e($form['escola']) ?>">
    </div>
    <div>
      <label for="modelo_id">Modelo de declaração</label>
      <select id="modelo_id" name="modelo_id">
        <?php foreach ($modelos as $m): ?>
          <option value="<?= (int)$m['id'] ?>"<?= (string)$m['id'] === $form['modelo_id'] ? ' selected' : '' ?>><?= e($m['nome']) ?></option>
        <?php endforeach; ?>
      </select>
    </div>
  </div>
  <div class="acoes"><button class="botao" type="submit">Importar</button></div>
</form>
<?php rodape();
