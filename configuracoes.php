<?php
require __DIR__ . '/app/carregar.php';
exigir_login();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $acao = $_POST['acao'] ?? '';
    if ($acao === 'gerais') {
        config_set('escola_padrao', mb_substr(trim((string)($_POST['escola_padrao'] ?? '')), 0, 200));
        config_set('casas_decimais', (string)max(0, min(2, (int)($_POST['casas_decimais'] ?? 1))));
        $min = converter_nota($_POST['media_minima'] ?? '6');
        config_set('media_minima', (string)($min ?? 6));
        flash('Configurações salvas.');
    } elseif ($acao === 'senha') {
        $u = q('SELECT * FROM usuarios WHERE id = ?', [$_SESSION['usuario_id']])->fetch();
        $nova = (string)($_POST['nova'] ?? '');
        if (!$u || !password_verify((string)($_POST['atual'] ?? ''), $u['senha_hash'])) {
            flash('Senha atual incorreta.', 'erro');
        } elseif (!senha_valida($nova)) {
            flash('A nova senha deve ter pelo menos 8 caracteres.', 'erro');
        } elseif ($nova !== ($_POST['confirmar'] ?? '')) {
            flash('As senhas não conferem.', 'erro');
        } else {
            q('UPDATE usuarios SET senha_hash = ? WHERE id = ?', [password_hash($nova, PASSWORD_DEFAULT), $u['id']]);
            flash('Senha alterada.');
        }
    } elseif ($acao === 'novo_usuario') {
        $usuario = trim((string)($_POST['usuario'] ?? ''));
        $senha = (string)($_POST['senha'] ?? '');
        if ($usuario === '' || !senha_valida($senha)) {
            flash('Informe o usuário e uma senha de pelo menos 8 caracteres.', 'erro');
        } elseif (q('SELECT 1 FROM usuarios WHERE usuario = ?', [$usuario])->fetchColumn()) {
            flash('Já existe um usuário com esse nome.', 'erro');
        } else {
            q('INSERT INTO usuarios (usuario, senha_hash, criado_em) VALUES (?, ?, ?)',
              [mb_substr($usuario, 0, 60), password_hash($senha, PASSWORD_DEFAULT), agora()]);
            flash('Usuário ' . $usuario . ' criado.');
        }
    } elseif ($acao === 'excluir_usuario') {
        $uid = (int)($_POST['id'] ?? 0);
        if ($uid === (int)$_SESSION['usuario_id']) {
            flash('Você não pode excluir o próprio usuário.', 'erro');
        } else {
            q('DELETE FROM usuarios WHERE id = ?', [$uid]);
            flash('Usuário excluído.');
        }
    }
    redirecionar('configuracoes.php');
}

$usuarios = q('SELECT id, usuario, criado_em FROM usuarios ORDER BY usuario')->fetchAll();
topo('Configurações'); ?>
<h1>Configurações</h1>
<form method="post" class="cartao">
  <?= csrf_campo() ?><input type="hidden" name="acao" value="gerais">
  <h2>Geral</h2>
  <div class="grade">
    <div><label>Escola padrão</label><input type="text" name="escola_padrao" value="<?= e(config_get('escola_padrao', 'EEFTI Teresinha Cavalcante Dantas')) ?>"></div>
    <div><label>Casas decimais nas médias</label>
      <select name="casas_decimais"><?php foreach ([0, 1, 2] as $c): ?><option<?= casas_decimais() === $c ? ' selected' : '' ?>><?= $c ?></option><?php endforeach; ?></select></div>
    <div><label>Média mínima (destaque em vermelho)</label><input type="text" name="media_minima" value="<?= e(config_get('media_minima', '6')) ?>"></div>
  </div>
  <div class="acoes"><button class="botao" type="submit">Salvar</button></div>
</form>

<form method="post" class="cartao">
  <?= csrf_campo() ?><input type="hidden" name="acao" value="senha">
  <h2>Trocar minha senha</h2>
  <div class="grade">
    <div><label>Senha atual</label><input type="password" name="atual" autocomplete="current-password" required></div>
    <div><label>Nova senha</label><input type="password" name="nova" minlength="8" autocomplete="new-password" required></div>
    <div><label>Confirmar</label><input type="password" name="confirmar" minlength="8" autocomplete="new-password" required></div>
  </div>
  <div class="acoes"><button class="botao" type="submit">Alterar senha</button></div>
</form>

<div class="cartao">
  <h2>Usuários</h2>
  <table>
    <?php foreach ($usuarios as $u): ?>
      <tr><td><?= e($u['usuario']) ?></td><td class="suave">desde <?= e(date('d/m/Y', strtotime($u['criado_em']))) ?></td>
        <td class="num"><?php if ((int)$u['id'] !== (int)$_SESSION['usuario_id']): ?>
          <form method="post" class="inline" onsubmit="return confirm('Excluir este usuário?')"><?= csrf_campo() ?>
            <input type="hidden" name="acao" value="excluir_usuario"><input type="hidden" name="id" value="<?= (int)$u['id'] ?>">
            <button class="botao peq perigo" type="submit">Excluir</button></form>
        <?php else: ?><span class="suave">você</span><?php endif; ?></td></tr>
    <?php endforeach; ?>
  </table>
  <form method="post"><?= csrf_campo() ?><input type="hidden" name="acao" value="novo_usuario">
    <div class="grade">
      <div><label>Novo usuário</label><input type="text" name="usuario" maxlength="60" required></div>
      <div><label>Senha (mín. 8)</label><input type="password" name="senha" minlength="8" autocomplete="new-password" required></div>
    </div>
    <div class="acoes"><button class="botao" type="submit">Adicionar usuário</button></div>
  </form>
</div>
<?php rodape();
