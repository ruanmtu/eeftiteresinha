<?php
require __DIR__ . '/app/carregar.php';

if (!existe_usuario()) {
    redirecionar('configurar.php');
}
if (!empty($_SESSION['usuario_id'])) {
    redirecionar('index.php');
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (ip_bloqueado()) {
        flash('Muitas tentativas incorretas. Aguarde 15 minutos e tente de novo.', 'erro');
    } else {
        $usuario = trim((string)($_POST['usuario'] ?? ''));
        $senha = (string)($_POST['senha'] ?? '');
        $u = q('SELECT * FROM usuarios WHERE usuario = ?', [$usuario])->fetch();
        if ($u && password_verify($senha, $u['senha_hash'])) {
            session_regenerate_id(true);
            $_SESSION['usuario_id'] = (int)$u['id'];
            $_SESSION['usuario'] = $u['usuario'];
            if (password_needs_rehash($u['senha_hash'], PASSWORD_DEFAULT)) {
                q('UPDATE usuarios SET senha_hash = ? WHERE id = ?', [password_hash($senha, PASSWORD_DEFAULT), $u['id']]);
            }
            redirecionar('index.php');
        }
        registrar_falha_login();
        flash('Usuário ou senha incorretos.', 'erro');
    }
    redirecionar('login.php');
}

topo('Entrar', false); ?>
<div class="cartao">
  <h1>Declarações</h1>
  <p class="suave">EEFTI Teresinha Cavalcante Dantas</p>
  <form method="post">
    <?= csrf_campo() ?>
    <label for="usuario">Usuário</label>
    <input type="text" id="usuario" name="usuario" autocomplete="username" required autofocus>
    <label for="senha">Senha</label>
    <input type="password" id="senha" name="senha" autocomplete="current-password" required>
    <div class="acoes"><button class="botao" type="submit">Entrar</button></div>
  </form>
</div>
<?php rodape();
