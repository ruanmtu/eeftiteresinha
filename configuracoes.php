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
    }
    redirecionar('configuracoes.php');
}

topo('Configurações', 'Escola, médias e a sua senha.', '<a class="btn btn-light" href="usuarios.php"><i class="bi bi-person-badge"></i>Usuários</a>'); ?>
<form method="post" class="sl-card">
    <?= csrf_campo() ?><input type="hidden" name="acao" value="gerais">
    <div class="sl-card-cab"><h2><i class="bi bi-sliders"></i>Geral</h2></div>
    <div class="sl-card-corpo">
        <div class="row g-3">
            <div class="col-md-6"><label class="form-label">Escola padrão (vai na declaração)</label><input class="form-control" type="text" name="escola_padrao" value="<?= e(config_get('escola_padrao', 'EEFTI Teresinha Cavalcante Dantas')) ?>"></div>
            <div class="col-md-3"><label class="form-label">Casas decimais nas médias</label>
                <select class="form-select" name="casas_decimais"><?php foreach ([0, 1, 2] as $c): ?><option<?= casas_decimais() === $c ? ' selected' : '' ?>><?= $c ?></option><?php endforeach; ?></select></div>
            <div class="col-md-3"><label class="form-label">Média mínima (destaque em vermelho)</label><input class="form-control" type="text" name="media_minima" value="<?= e(config_get('media_minima', '6')) ?>"></div>
        </div>
        <div class="mt-3"><button class="btn btn-primary" type="submit"><i class="bi bi-check2"></i>Salvar</button></div>
    </div>
</form>

<div class="row g-3">
<div class="col-lg-5">
<form method="post" class="sl-card" id="senha">
    <?= csrf_campo() ?><input type="hidden" name="acao" value="senha">
    <div class="sl-card-cab"><h2><i class="bi bi-key"></i>Trocar minha senha</h2></div>
    <div class="sl-card-corpo">
        <div class="mb-3"><label class="form-label">Senha atual</label><input class="form-control" type="password" name="atual" autocomplete="current-password" required></div>
        <div class="mb-3"><label class="form-label">Nova senha (mínimo 8)</label><input class="form-control" type="password" name="nova" minlength="8" autocomplete="new-password" required></div>
        <div class="mb-3"><label class="form-label">Confirmar nova senha</label><input class="form-control" type="password" name="confirmar" minlength="8" autocomplete="new-password" required></div>
        <button class="btn btn-primary" type="submit"><i class="bi bi-shield-check"></i>Alterar senha</button>
    </div>
</form>
</div>
<div class="col-lg-7">
<div class="sl-card">
    <div class="sl-card-cab"><h2><i class="bi bi-person-badge"></i>Usuários</h2></div>
    <div class="sl-card-corpo">
        <p class="text-secondary">Crie, edite (e-mail e senha) ou exclua quem pode entrar no sistema.</p>
        <a class="btn btn-primary" href="usuarios.php"><i class="bi bi-person-badge"></i>Gerenciar usuários</a>
    </div>
</div>
</div>
</div>
<?php rodape();
