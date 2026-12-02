<?php
/* Usuários: criar com senha definida aqui, editar (e-mail/usuário e senha) e excluir. */
require __DIR__ . '/app/carregar.php';
exigir_login();

const MAX_USUARIO = 60;

function validar_login(string $usuario, int $ignorarId = 0): ?string
{
    if ($usuario === '') {
        return 'Informe o e-mail ou nome de usuário.';
    }
    if (mb_strlen($usuario) > MAX_USUARIO) {
        return 'O e-mail/usuário pode ter no máximo ' . MAX_USUARIO . ' caracteres.';
    }
    if (str_contains($usuario, '@') && !filter_var($usuario, FILTER_VALIDATE_EMAIL)) {
        return 'Esse e-mail não parece válido. Confira se digitou certo.';
    }
    if (q('SELECT 1 FROM usuarios WHERE usuario = ? AND id <> ?', [$usuario, $ignorarId])->fetchColumn()) {
        return 'Já existe um usuário com esse e-mail/nome.';
    }
    return null;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $acao = $_POST['acao'] ?? '';
    $usuario = mb_strtolower(trim((string)($_POST['usuario'] ?? '')));
    $senha = (string)($_POST['senha'] ?? '');

    if ($acao === 'criar') {
        if ($erro = validar_login($usuario)) {
            flash($erro, 'erro');
        } elseif (!senha_valida($senha)) {
            flash('A senha deve ter pelo menos 8 caracteres.', 'erro');
        } else {
            q('INSERT INTO usuarios (usuario, senha_hash, criado_em) VALUES (?, ?, ?)',
              [$usuario, password_hash($senha, PASSWORD_DEFAULT), agora()]);
            flash('Usuário ' . $usuario . ' criado. Passe a senha definida para a pessoa.');
        }
        redirecionar('usuarios.php');
    }

    if ($acao === 'editar') {
        $id = (int)($_POST['id'] ?? 0);
        $atual = q('SELECT * FROM usuarios WHERE id = ?', [$id])->fetch();
        if (!$atual) {
            flash('Usuário não encontrado.', 'erro');
            redirecionar('usuarios.php');
        }
        if ($erro = validar_login($usuario, $id)) {
            flash($erro, 'erro');
            redirecionar('usuarios.php?editar=' . $id);
        }
        if ($senha !== '' && !senha_valida($senha)) {
            flash('A nova senha deve ter pelo menos 8 caracteres (ou deixe em branco para manter a atual).', 'erro');
            redirecionar('usuarios.php?editar=' . $id);
        }
        q('UPDATE usuarios SET usuario = ? WHERE id = ?', [$usuario, $id]);
        if ($senha !== '') {
            q('UPDATE usuarios SET senha_hash = ? WHERE id = ?', [password_hash($senha, PASSWORD_DEFAULT), $id]);
        }
        if ($id === (int)$_SESSION['usuario_id']) {
            $_SESSION['usuario'] = $usuario;
        }
        flash('Usuário atualizado' . ($senha !== '' ? ' e senha trocada' : '') . '. '
            . ($id === (int)$_SESSION['usuario_id'] && $usuario !== $atual['usuario'] ? 'No próximo login, entre com: ' . $usuario : ''));
        redirecionar('usuarios.php');
    }

    if ($acao === 'excluir') {
        $id = (int)($_POST['id'] ?? 0);
        if ($id === (int)$_SESSION['usuario_id']) {
            flash('Você não pode excluir o próprio usuário.', 'erro');
        } else {
            q('DELETE FROM usuarios WHERE id = ?', [$id]);
            flash('Usuário excluído.');
        }
        redirecionar('usuarios.php');
    }
}

$usuarios = q('SELECT id, usuario, criado_em FROM usuarios ORDER BY usuario')->fetchAll();
$editar = isset($_GET['editar']) ? q('SELECT id, usuario FROM usuarios WHERE id = ?', [(int)$_GET['editar']])->fetch() : null;

topo('Usuários', 'Quem pode entrar no sistema de declarações.'); ?>

<?php if ($editar): $eu = (int)$editar['id'] === (int)$_SESSION['usuario_id']; ?>
<form method="post" class="sl-card" id="editar" autocomplete="off">
    <?= csrf_campo() ?><input type="hidden" name="acao" value="editar"><input type="hidden" name="id" value="<?= (int)$editar['id'] ?>">
    <div class="sl-card-cab"><h2><i class="bi bi-pencil-square"></i>Editar usuário<?= $eu ? ' (você)' : '' ?></h2></div>
    <div class="sl-card-corpo">
        <div class="row g-3">
            <div class="col-md-6"><label class="form-label" for="eUsuario">E-mail (ou usuário) para entrar</label>
                <input class="form-control" type="text" id="eUsuario" name="usuario" value="<?= e($editar['usuario']) ?>" maxlength="<?= MAX_USUARIO ?>" inputmode="email" required autofocus></div>
            <div class="col-md-6"><label class="form-label" for="eSenha">Nova senha <span class="text-secondary fw-normal">(deixe em branco para manter)</span></label>
                <input class="form-control" type="text" id="eSenha" name="senha" minlength="8" autocomplete="new-password" placeholder="Mínimo 8 caracteres"></div>
        </div>
        <?php if ($eu): ?><div class="sl-aviso atencao mt-3 mb-0"><i class="bi bi-info-circle-fill"></i><span>Se trocar o e-mail, use o novo no próximo login.</span></div><?php endif; ?>
        <div class="d-flex gap-2 mt-3">
            <button class="btn btn-primary" type="submit"><i class="bi bi-check2"></i>Salvar alterações</button>
            <a class="btn btn-light" href="usuarios.php">Cancelar</a>
        </div>
    </div>
</form>
<?php endif; ?>

<div class="row g-3">
<div class="col-lg-7">
<div class="sl-card sl-lista">
    <div class="sl-card-cab"><h2><i class="bi bi-person-badge"></i>Usuários</h2><small><?= count($usuarios) ?> com acesso</small></div>
    <div class="sl-tab-rolar">
    <table class="sl-tab">
        <thead><tr><th>E-mail / usuário</th><th>Criado em</th><th class="num">Ações</th></tr></thead>
        <tbody>
        <?php foreach ($usuarios as $u): $eu = (int)$u['id'] === (int)$_SESSION['usuario_id']; ?>
            <tr>
                <td><span class="d-inline-flex align-items-center gap-2"><span class="sl-av"><?= e(iniciais(preg_replace('/@.*/', '', $u['usuario']) ?: $u['usuario'])) ?></span>
                    <b class="text-body"><?= e($u['usuario']) ?></b><?= $eu ? ' <span class="sl-selo ok">você</span>' : '' ?></span></td>
                <td><?= e(date('d/m/Y', strtotime($u['criado_em']))) ?></td>
                <td class="num" style="white-space:nowrap">
                    <a class="sl-acao" href="usuarios.php?editar=<?= (int)$u['id'] ?>#editar" title="Editar"><i class="bi bi-pencil"></i></a>
                    <?php if (!$eu): ?>
                    <form method="post" class="d-inline"><?= csrf_campo() ?><input type="hidden" name="acao" value="excluir"><input type="hidden" name="id" value="<?= (int)$u['id'] ?>">
                        <button class="sl-acao perigo" title="Excluir" data-confirmar="<?= e($u['usuario']) ?> perde o acesso ao sistema." data-titulo="Excluir usuário?"><i class="bi bi-trash3"></i></button></form>
                    <?php endif; ?>
                </td>
            </tr>
        <?php endforeach; ?>
        </tbody>
    </table>
    </div>
</div>
</div>
<div class="col-lg-5">
<form method="post" class="sl-card" autocomplete="off">
    <?= csrf_campo() ?><input type="hidden" name="acao" value="criar">
    <div class="sl-card-cab"><h2><i class="bi bi-person-plus"></i>Novo usuário</h2></div>
    <div class="sl-card-corpo">
        <div class="mb-3"><label class="form-label" for="nUsuario">E-mail (ou usuário)</label>
            <input class="form-control" type="text" id="nUsuario" name="usuario" maxlength="<?= MAX_USUARIO ?>" inputmode="email" placeholder="nome@escola.com" required></div>
        <div class="mb-3"><label class="form-label" for="nSenha">Senha definida por você</label>
            <div class="input-group">
                <input class="form-control" type="text" id="nSenha" name="senha" minlength="8" autocomplete="new-password" placeholder="Mínimo 8 caracteres" required>
                <button class="btn btn-light" type="button" id="gerarSenha" title="Gerar uma senha"><i class="bi bi-shuffle"></i>Gerar</button>
            </div>
            <small class="text-secondary">Anote e passe para a pessoa. Ela pode trocar depois em Configurações.</small></div>
        <button class="btn btn-primary w-100" type="submit"><i class="bi bi-person-check"></i>Criar usuário</button>
    </div>
</form>
</div>
</div>
<script>
document.getElementById('gerarSenha').addEventListener('click', () => {
    const c = 'abcdefghjkmnpqrstuvwxyzABCDEFGHJKLMNPQRSTUVWXYZ23456789', a = new Uint32Array(10);
    crypto.getRandomValues(a); document.getElementById('nSenha').value = [...a].map(n => c[n % c.length]).join('');
});
</script>
<?php rodape();
