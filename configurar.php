<?php
/** Criação do primeiro usuário. Só funciona enquanto o banco não tiver nenhum usuário. */
require __DIR__ . '/app/carregar.php';

if (existe_usuario()) {
    redirecionar('login.php');
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $usuario = mb_strtolower(trim((string)($_POST['usuario'] ?? '')));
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

ob_start(); ?>
<div class="lx-caixa">
    <img class="lx-logo" src="assets/img/logo-escola-2026.png" alt="EEEP Venceslau Vieira Batista" width="1367" height="438">
    <h2>Primeiro acesso</h2>
    <p class="lx-sub">Crie o usuário administrador. Esta tela some assim que o primeiro usuário for criado.</p>
    <?= aviso_entrada() ?>
    <form method="post" novalidate data-entrar>
        <?= csrf_campo() ?>
        <label for="usuario">E-mail</label>
        <div class="lx-campo"><i class="bi bi-envelope"></i><input type="text" id="usuario" name="usuario" maxlength="60" inputmode="email" placeholder="seu@email.com" required autofocus></div>
        <label for="senha">Senha (mínimo 8 caracteres)</label>
        <div class="lx-campo"><i class="bi bi-lock"></i><input type="password" id="senha" name="senha" minlength="8" autocomplete="new-password" placeholder="Crie uma senha" required>
            <button type="button" id="verSenha" class="lx-ver" aria-label="Mostrar senha" aria-pressed="false"><i class="bi bi-eye-fill"></i></button></div>
        <label for="confirmar">Confirmar senha</label>
        <div class="lx-campo"><i class="bi bi-shield-lock"></i><input type="password" id="confirmar" name="confirmar" minlength="8" autocomplete="new-password" placeholder="Repita a senha" required></div>
        <p class="lx-caps" id="avisoCaps" hidden><i class="bi bi-capslock-fill"></i>Caps Lock ligado</p>
        <button class="lx-entrar" type="submit" data-texto="Criar administrador" data-enviando="Criando…"><i class="bi bi-person-check"></i><span>Criar administrador</span></button>
    </form>
</div>
<?php tela_entrada('Primeiro acesso', ob_get_clean());
