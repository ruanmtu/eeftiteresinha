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
topo('Modelos'); ?>
<h1>Modelos de declaração</h1>
<div class="cartao">
  <table>
    <?php foreach ($modelos as $m): ?>
      <tr>
        <td><strong><?= e($m['nome']) ?></strong> <?= $m['padrao'] ? '<span class="etiqueta">padrão</span>' : '' ?></td>
        <td class="num">
          <a class="botao peq secundario" href="modelos.php?baixar=<?= (int)$m['id'] ?>">Baixar .docx</a>
          <?php if (!$m['padrao']): ?>
          <form method="post" class="inline"><?= csrf_campo() ?><input type="hidden" name="acao" value="padrao"><input type="hidden" name="id" value="<?= (int)$m['id'] ?>"><button class="botao peq secundario">Tornar padrão</button></form>
          <form method="post" class="inline" onsubmit="return confirm('Excluir modelo?')"><?= csrf_campo() ?><input type="hidden" name="acao" value="excluir"><input type="hidden" name="id" value="<?= (int)$m['id'] ?>"><button class="botao peq perigo">Excluir</button></form>
          <?php endif; ?>
        </td>
      </tr>
    <?php endforeach; ?>
  </table>
</div>
<form method="post" enctype="multipart/form-data" class="cartao">
  <?= csrf_campo() ?><input type="hidden" name="acao" value="enviar">
  <h2>Enviar novo modelo (.docx)</h2>
  <p class="suave">Baixe o modelo atual, edite no Word e mantenha os campos entre chaves duplas. Campos disponíveis:</p>
  <p><?php foreach (array_merge(['nome', 'matricula', 'escola', 'turma', 'ano_letivo', 'data', 'data_extenso', 'media_geral'], array_keys(DISCIPLINAS)) as $c): ?><span class="etiqueta">{{<?= e($c) ?>}}</span><?php endforeach; ?></p>
  <div class="grade">
    <div><label>Nome do modelo</label><input type="text" name="nome" maxlength="150"></div>
    <div><label>Arquivo</label><input type="file" name="arquivo" accept=".docx" required></div>
  </div>
  <div class="acoes"><button class="botao" type="submit">Enviar</button></div>
</form>
<?php rodape();
