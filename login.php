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
        flash('E-mail ou senha não conferem.', 'erro');
    }
    redirecionar('login.php');
}

ob_start(); ?>
<div class="lx-caixa" id="telaEntrar">
    <img class="lx-logo" src="assets/img/logo-escola-2026.png" alt="EEEP Venceslau Vieira Batista" width="1367" height="438">
    <h2>Entrar na conta</h2>
    <p class="lx-sub">Declarações escolares: use o e-mail e a senha cadastrados pela secretaria.</p>
    <?= aviso_entrada() ?>
    <form method="post" novalidate data-entrar>
        <?= csrf_campo() ?>
        <label for="usuario">E-mail</label>
        <div class="lx-campo"><i class="bi bi-envelope"></i><input type="text" id="usuario" name="usuario" autocomplete="username" inputmode="email" placeholder="seu@email.com" required autofocus></div>
        <label for="senha">Senha</label>
        <div class="lx-campo"><i class="bi bi-lock"></i><input type="password" id="senha" name="senha" autocomplete="current-password" placeholder="Digite sua senha" required>
            <button type="button" id="verSenha" class="lx-ver" aria-label="Mostrar senha" aria-pressed="false"><i class="bi bi-eye-fill"></i></button></div>
        <p class="lx-caps" id="avisoCaps" hidden><i class="bi bi-capslock-fill"></i>Caps Lock ligado</p>
        <div class="lx-linha"><a href="#esqueci" id="linkEsqueci">Esqueceu sua senha?</a></div>
        <button class="lx-entrar" type="submit"><i class="bi bi-box-arrow-in-right"></i><span>Entrar</span></button>
    </form>
    <a class="lx-voltar" href="https://eeepvenceslau.com.br"><i class="bi bi-arrow-left"></i>Voltar para o site da escola</a>
</div>
<div class="lx-caixa" id="telaEsqueci" hidden>
    <span class="lx-icone"><i class="bi bi-key-fill"></i></span>
    <h2>Esqueceu a senha?</h2>
    <p class="lx-sub">A troca de senha é feita pelo <strong>administrador do sistema</strong>: ele define uma senha nova para você em Usuários.</p>
    <ul class="lx-contatos">
        <li><span><i class="bi bi-envelope"></i></span><div><small>E-mail da escola</small><a href="mailto:eeepboaviagem@escola.ce.gov.br">eeepboaviagem@escola.ce.gov.br</a></div></li>
        <li><span><i class="bi bi-telephone"></i></span><div><small>Telefone</small><a href="tel:8531067662">(85) 3106-7662</a></div></li>
        <li><span><i class="bi bi-clock"></i></span><div><small>Atendimento</small>08h às 11h | 13h às 16h</div></li>
    </ul>
    <button type="button" class="lx-secundario" id="voltarLogin"><i class="bi bi-arrow-left"></i>Voltar para o login</button>
</div>
<?php tela_entrada('Entrar', ob_get_clean());
