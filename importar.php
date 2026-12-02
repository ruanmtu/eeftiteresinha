<?php
require __DIR__ . '/app/carregar.php';
require __DIR__ . '/app/prompt_ia.php';
exigir_login();

$form = [
    'texto'      => '',
    'turma'      => '',
    'escola'     => config_get('escola_padrao', 'EEFTI Teresinha Cavalcante Dantas'),
    'ano_letivo' => date('Y'),
];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    foreach ($form as $k => $_) {
        $form[$k] = trim((string)($_POST[$k] ?? ''));
    }

    try {
        if ($form['texto'] === '') {
            throw new InvalidArgumentException('Cole na caixa o JSON que a IA devolveu.');
        }
        [$gerais, $alunos, $avisos] = ler_json($form['texto']);

        // o que foi digitado no formulário vale mais que o JSON
        $turma = $form['turma'] !== '' ? $form['turma'] : (string)($gerais['turma'] ?? '');
        $escola = $form['escola'] !== '' ? $form['escola'] : (string)($gerais['escola'] ?? '');
        $ano = $form['ano_letivo'] !== '' ? $form['ano_letivo'] : (string)($gerais['ano_letivo'] ?? '');
        if ($turma === '') {
            throw new InvalidArgumentException('Informe o nome da turma (no formulário ou no campo "turma" do JSON).');
        }

        db()->beginTransaction();
        q('INSERT INTO turmas (turma, escola, ano_letivo, usuario_id, json_original, criado_em)
           VALUES (?, ?, ?, ?, ?, ?)',
          [mb_substr($turma, 0, 100), mb_substr($escola, 0, 200), mb_substr($ano, 0, 20),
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

topo('Gerar Declarações', 'Cole a resposta da IA e o sistema preenche a declaração de cada aluno.'); ?>

<form method="post" id="formGerar">
<?= csrf_campo() ?>
<div class="sl-ia">
    <div class="sl-ia-topo">
        <span class="sl-ia-ic"><i class="bi bi-file-earmark-text"></i></span>
        <div class="sl-ia-tit"><h2>Gerar Declarações</h2><p>A IA lê os boletins e calcula as médias do 1º ao 3º período; o sistema preenche as declarações.</p></div>
        <ol class="sl-ia-passos">
            <li><b>1</b><span><strong>Copie o prompt</strong> e cole na IA com os boletins</span></li>
            <li><b>2</b><span><strong>Cole a resposta</strong> (o JSON) na caixa abaixo</span></li>
            <li><b>3</b><span><strong>Gerar Declarações</strong> e baixe em PDF ou Word</span></li>
        </ol>
    </div>
    <div class="sl-ia-corpo">
        <label class="form-label" for="json">Resposta da IA</label>
        <div class="sl-ia-cola dc-cola<?= $form['texto'] !== '' ? ' aberta' : '' ?>" id="caixaCola">
            <i class="bi bi-clipboard-check"></i>
            <textarea class="form-control sl-ia-texto" id="json" name="texto" rows="1" spellcheck="false"
                      placeholder="Clique aqui e cole (Ctrl+V) o JSON que a IA devolveu…"><?= e($form['texto']) ?></textarea>
            <span class="dc-cola-info" id="colaInfo" hidden></span>
        </div>
        <div class="sl-ia-acoes">
            <button type="button" class="btn btn-light" id="copiarPrompt"><i class="bi bi-clipboard"></i><span>Copiar prompt para a IA</span></button>
            <button class="btn btn-primary sl-ia-preencher" type="submit"><i class="bi bi-file-earmark-text"></i>Gerar Declarações</button>
        </div>
        <template id="prompt"><?= e(prompt_ia()) ?></template>
    </div>
</div>

<div class="sl-card">
    <div class="sl-card-cab"><h2><i class="bi bi-building"></i>Dados da turma</h2><small>Opcional: se ficar vazio, usa o que veio no JSON.</small></div>
    <div class="sl-card-corpo">
        <div class="row g-3">
            <div class="col-md-4"><label class="form-label" for="turma">Turma</label><input class="form-control" type="text" id="turma" name="turma" value="<?= e($form['turma']) ?>" placeholder="9º Ano A"></div>
            <div class="col-md-2"><label class="form-label" for="ano_letivo">Ano letivo</label><input class="form-control" type="text" id="ano_letivo" name="ano_letivo" value="<?= e($form['ano_letivo']) ?>"></div>
            <div class="col-md-6"><label class="form-label" for="escola">Escola (vai na declaração)</label><input class="form-control" type="text" id="escola" name="escola" value="<?= e($form['escola']) ?>"></div>
        </div>
    </div>
</div>
</form>
<script>
(() => {
  const caixa = document.getElementById('caixaCola'), ta = document.getElementById('json'), info = document.getElementById('colaInfo');
  const abrir = () => caixa.classList.add('aberta');
  const ajustar = () => {
    if (!ta.value.trim() && document.activeElement !== ta) caixa.classList.remove('aberta');
    const t = ta.value.trim();
    if (!t) { info.hidden = true; return; }
    try { const j = JSON.parse(t.replace(/^```(?:json)?|```$/g, '').trim()); const l = Array.isArray(j) ? j : (j.alunos || []);
          info.hidden = false; info.className = 'dc-cola-info ok'; info.innerHTML = '<i class="bi bi-check-circle-fill"></i>' + l.length + ' aluno(s) encontrados' + (j.turma ? ' · ' + j.turma : '');
    } catch (e) { info.hidden = false; info.className = 'dc-cola-info'; info.innerHTML = '<i class="bi bi-info-circle"></i>Colado. Se a IA escreveu algo antes do JSON, apague esse texto.'; }
  };
  ta.addEventListener('focus', abrir);
  ta.addEventListener('paste', () => { abrir(); setTimeout(ajustar, 0); });
  ta.addEventListener('input', ajustar);
  ta.addEventListener('blur', ajustar);
  if (ta.value.trim()) ajustar();
  document.getElementById('formGerar').addEventListener('submit', e => {
    if (!ta.value.trim()) { e.preventDefault(); abrir(); ta.focus(); }
  });
  const bt = document.getElementById('copiarPrompt');
  bt.addEventListener('click', () => {
    navigator.clipboard.writeText(document.getElementById('prompt').content.textContent).then(() => {
      bt.querySelector('span').textContent = 'Prompt copiado!'; bt.querySelector('i').className = 'bi bi-check2';
      setTimeout(() => { bt.querySelector('span').textContent = 'Copiar prompt para a IA'; bt.querySelector('i').className = 'bi bi-clipboard'; }, 2500);
    });
  });
})();
</script>
<?php rodape();
