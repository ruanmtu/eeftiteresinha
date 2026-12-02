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
topo('Configurações', 'Escola, médias, senha e usuários do sistema.'); ?>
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
<div class="sl-card sl-lista" id="usuarios">
    <div class="sl-card-cab"><h2><i class="bi bi-person-badge"></i>Usuários</h2><small><?= count($usuarios) ?> com acesso</small></div>
    <table class="sl-tab">
        <thead><tr><th>Usuário</th><th>Desde</th><th class="num"></th></tr></thead>
        <tbody>
        <?php foreach ($usuarios as $u): ?>
            <tr><td><span class="d-inline-flex align-items-center gap-2"><span class="sl-av"><?= e(iniciais($u['usuario'])) ?></span><b class="text-body"><?= e($u['usuario']) ?></b></span></td>
                <td><?= e(date('d/m/Y', strtotime($u['criado_em']))) ?></td>
                <td class="num"><?php if ((int)$u['id'] !== (int)$_SESSION['usuario_id']): ?>
                    <form method="post" class="d-inline"><?= csrf_campo() ?><input type="hidden" name="acao" value="excluir_usuario"><input type="hidden" name="id" value="<?= (int)$u['id'] ?>">
                    <button class="sl-acao perigo" title="Excluir" data-confirmar="O usuário <?= e($u['usuario']) ?> perde o acesso ao sistema." data-titulo="Excluir usuário?"><i class="bi bi-trash3"></i></button></form>
                <?php else: ?><span class="sl-selo ok">você</span><?php endif; ?></td></tr>
        <?php endforeach; ?>
        </tbody>
    </table>
    <form method="post" class="sl-card-corpo" style="border-top:1px solid var(--borda)"><?= csrf_campo() ?><input type="hidden" name="acao" value="novo_usuario">
        <div class="row g-3">
            <div class="col-md-5"><label class="form-label">Novo usuário</label><input class="form-control" type="text" name="usuario" maxlength="60" required></div>
            <div class="col-md-4"><label class="form-label">Senha (mín. 8)</label><input class="form-control" type="password" name="senha" minlength="8" autocomplete="new-password" required></div>
            <div class="col-md-3 d-flex align-items-end"><button class="btn btn-primary w-100" type="submit"><i class="bi bi-person-plus"></i>Adicionar</button></div>
        </div>
    </form>
</div>
</div>
</div>
<?php rodape();
