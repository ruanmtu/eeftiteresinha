<?php
/** Criação do primeiro usuário. Só funciona enquanto o banco não tiver nenhum usuário. */
require __DIR__ . '/app/carregar.php';

if (existe_usuario()) {
    redirecionar('login.php');
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $usuario = trim((string)($_POST['usuario'] ?? ''));
    $senha = (string)($_POST['senha'] ?? '');
    if ($usuario === '' || mb_strlen($usuario) > 60) {
        flash('Informe um nome de usuário (até 60 caracteres).', 'erro');
    } elseif (!senha_valida($senha)) {
        flash('A senha deve ter pelo menos 8 caracteres.', 'erro');
    } elseif ($senha !== ($_POST['confirmar'] ?? '')) {
        flash('As senhas não conferem.', 'erro');
    } else {
        q('INSERT INTO usuarios (usuario, senha_hash, criado_em) VALUES (?, ?, ?)',
          [$usuario, password_hash($senha, PASSWORD_DEFAULT), agora()]);
        flash('Administrador criado. Agora faça login.');
        redirecionar('login.php');
    }
    redirecionar('configurar.php');
}

topo('Primeiro acesso', false); ?>
<div class="cartao">
  <h1>Primeiro acesso</h1>
  <p class="suave">Crie o usuário administrador. Esta tela some assim que o primeiro usuário for criado.</p>
  <form method="post">
    <?= csrf_campo() ?>
    <label for="usuario">Usuário</label>
    <input type="text" id="usuario" name="usuario" maxlength="60" required autofocus>
    <label for="senha">Senha (mínimo 8 caracteres)</label>
    <input type="password" id="senha" name="senha" minlength="8" autocomplete="new-password" required>
    <label for="confirmar">Confirmar senha</label>
    <input type="password" id="confirmar" name="confirmar" minlength="8" autocomplete="new-password" required>
    <div class="acoes"><button class="botao" type="submit">Criar administrador</button></div>
  </form>
</div>
<?php rodape();
