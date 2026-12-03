<?php
/* Estrutura das telas, igual ao sistema da Seleção da EEEP: cabeçalho verde com a logo e a conta,
   menu lateral verde-escuro (trilho de ícones no computador; gaveta no celular) e rodapé padrão.
   topo($titulo, $subtitulo, $acoes_cab) abre a página; rodape() fecha. */
declare(strict_types=1);

const VERSAO = '1.2';

/** Endereço de um arquivo de assets que muda quando o arquivo muda (o navegador nunca usa cópia velha). */
function asset(string $caminho): string
{
    $arq = __DIR__ . '/../' . $caminho;
    return $caminho . '?v=' . (is_file($arq) ? filemtime($arq) : VERSAO);
}

function cabeca_html(string $titulo): void
{ ?>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
<meta name="robots" content="noindex, nofollow">
<meta name="theme-color" content="#0b4a20">
<title><?= e($titulo) ?> · Declarações · EEEP Venceslau</title>
<link href="assets/vendor/icons/bootstrap-icons.min.css" rel="stylesheet">
<link rel="icon" href="assets/img/favicon.png" type="image/png">
<?php }

function usuario_atual(): array
{
    $login = (string)($_SESSION['usuario'] ?? '');
    $nome = preg_replace('/@.*/', '', $login) ?: $login;
    $partes = preg_split('/[\s._-]+/', trim($nome)) ?: [];
    $ini = mb_strtoupper(implode('', array_map(fn($p) => mb_substr($p, 0, 1), array_slice(array_filter($partes), 0, 2))));
    return ['nome' => $nome, 'login' => $login, 'iniciais' => $ini !== '' ? $ini : '?'];
}

function topo(string $titulo, string $subtitulo = '', string $acoes_cab = ''): void
{
    $u = usuario_atual();
    $total = (int)q('SELECT COUNT(*) FROM turmas')->fetchColumn();
    $menu = [
        'Declarações' => [
            ['index.php', 'grid-1x2', 'Turmas', $total],
            ['importar.php', 'file-earmark-text', 'Gerar Declarações', 0],
        ],
        'Minha conta' => [
            ['configuracoes.php#senha', 'key', 'Trocar senha', 0],
        ],
        'Administração' => [
            ['usuarios.php', 'person-badge', 'Usuários', 0],
            ['configuracoes.php', 'sliders', 'Configurações', 0],
        ],
    ];
    $aqui = basename($_SERVER['SCRIPT_NAME'] ?? '');
    if (in_array($aqui, ['turma.php', 'aluno.php', 'declaracao.php'], true)) {
        $aqui = 'index.php';
    }
    $av = fn(string $cl) => '<span class="avatar ' . $cl . '" aria-hidden="true">' . e($u['iniciais']) . '</span>';
    ?><!doctype html>
<html lang="pt-br">
<head>
<?php cabeca_html($titulo); ?>
<link href="assets/vendor/bootstrap/bootstrap.min.css" rel="stylesheet">
<link href="<?= asset('assets/css/escola.css') ?>" rel="stylesheet">
<link href="<?= asset('assets/css/selecao.css') ?>" rel="stylesheet">
<link href="<?= asset('assets/css/declaracoes.css') ?>" rel="stylesheet">
</head>
<body class="painel com-trilho">

<!-- Menu: trilho de ícones no computador, gaveta pelo botão "Menu" no celular -->
<aside class="offcanvas-lg offcanvas-start menu-gestao" tabindex="-1" id="menuLateral" aria-labelledby="menuTitulo">
    <div class="mg-topo">
        <img src="assets/img/logo-branca.png" alt="EEEP Venceslau Vieira Batista" width="1400" height="451">
        <button type="button" class="btn-close btn-close-white" data-bs-dismiss="offcanvas" data-bs-target="#menuLateral" aria-label="Fechar menu"></button>
    </div>
    <div class="mg-usuario">
        <?= $av('avatar-md') ?>
        <div class="min-w-0"><strong id="menuTitulo"><?= e($u['nome']) ?></strong><small>Secretaria escolar</small></div>
    </div>
    <div class="mg-busca"><i class="bi bi-search"></i><input type="search" id="menuFiltro" placeholder="Procurar no menu…" aria-label="Procurar no menu"></div>
    <nav class="mg-nav">
        <?php foreach ($menu as $grupo => $itens): ?>
            <div class="mg-grupo"><?= e($grupo) ?></div>
            <div class="mg-itens">
            <?php foreach ($itens as [$h, $i, $r, $c]): $ativo = $aqui === $h; ?>
                <a href="<?= e($h) ?>" title="<?= e($r) ?>" class="mg-item<?= $ativo ? ' ativo' : '' ?>"<?= $ativo ? ' aria-current="page"' : '' ?>>
                    <i class="bi bi-<?= $i ?>"></i><span><?= e($r) ?></span><?php if ($c): ?><span class="contagem" title="Turmas importadas"><?= $c ?></span><?php endif; ?>
                </a>
            <?php endforeach; ?>
            </div>
        <?php endforeach; ?>
    </nav>
    <div class="mg-rodape">
        <a href="https://eeepvenceslau.com.br" target="_blank" rel="noopener" title="Site da escola"><i class="bi bi-globe2"></i><span>Site da escola</span></a>
        <a href="logout.php" data-sair title="Sair"><i class="bi bi-box-arrow-right"></i><span>Sair</span></a>
        <small class="mg-versao" title="Versão do sistema">versão <?= VERSAO ?></small>
    </div>
</aside>

<header class="pn-cab">
    <div class="pn-barra">
        <div class="pn-largura pn-barra-linha">
            <a class="pn-logo sl-cabmarca" href="index.php" aria-label="Declarações · página inicial"><img src="assets/img/logo-branca.png" alt="EEEP Venceslau Vieira Batista" width="1400" height="451"><span class="sl-marca-sel">Declarações <b><?= date('Y') ?></b></span></a>
            <nav class="pn-atalhos" aria-label="Atalhos">
                <?php foreach ([['index.php', 'house-door', 'Turmas'], ['importar.php', 'file-earmark-text', 'Gerar Declarações']] as [$h, $i, $r]): ?>
                    <a href="<?= $h ?>" class="<?= $aqui === $h ? 'ativo' : '' ?>"><i class="bi bi-<?= $i ?>"></i><span><?= $r ?></span></a>
                <?php endforeach; ?>
            </nav>
            <div class="ms-auto">
                <a class="btn sino-btn" href="importar.php" title="Gerar Declarações" aria-label="Gerar Declarações"><i class="bi bi-file-earmark-text"></i></a>
            </div>
            <button class="pn-menu-btn" type="button" data-bs-toggle="offcanvas" data-bs-target="#menuLateral" aria-controls="menuLateral" aria-label="Abrir o menu completo">
                <span class="pn-menu-ic"><i class="bi bi-list"></i></span><span class="pn-menu-txt">Menu</span>
            </button>
            <div class="dropdown">
                <button class="btn usuario-btn" type="button" data-bs-toggle="dropdown" aria-expanded="false" aria-label="Minha conta">
                    <?= $av('avatar-sm') ?>
                    <span class="usuario-txt"><strong><?= e($u['nome']) ?></strong><small>Secretaria escolar</small></span>
                    <i class="bi bi-chevron-down usuario-seta"></i>
                </button>
                <div class="dropdown-menu dropdown-menu-end usuario-menu um2">
                    <div class="um2-capa">
                        <span class="um2-deco" aria-hidden="true"></span>
                        <span class="um2-foto"><?= $av('avatar-lg') ?><i class="um2-on" title="Conectado"></i></span>
                        <div class="um2-quem"><strong><?= e($u['nome']) ?></strong><span class="um2-cargo">Secretaria escolar</span><small><?= e($u['login']) ?></small></div>
                    </div>
                    <div class="um2-nivel"><i class="bi bi-shield-check"></i><span>Nível de acesso</span><b>Administrador</b></div>
                    <nav class="um2-itens">
                        <a href="configuracoes.php#senha"><i class="bi bi-key"></i><span>Trocar senha<small>Segurança do acesso</small></span><em class="bi bi-chevron-right"></em></a>
                        <a href="index.php"><i class="bi bi-grid-1x2"></i><span>Turmas<small><?= $total ?> turma(s) importada(s)</small></span><em class="bi bi-chevron-right"></em></a>
                        <a href="usuarios.php"><i class="bi bi-person-badge"></i><span>Usuários<small>Criar, editar e excluir</small></span><em class="bi bi-chevron-right"></em></a>
                        <a href="configuracoes.php"><i class="bi bi-sliders"></i><span>Configurações<small>Escola e médias</small></span><em class="bi bi-chevron-right"></em></a>
                    </nav>
                    <a class="um2-sair" href="logout.php" data-sair><i class="bi bi-box-arrow-right"></i>Sair do sistema</a>
                </div>
            </div>
        </div>
    </div>
</header>
<form method="post" action="logout.php" id="formSair" hidden><?= csrf_campo() ?></form>

<div class="conteudo">
    <main class="area">
        <div class="sl-cab-pag">
            <div><h1><?= e($titulo) ?></h1><?php if ($subtitulo !== ''): ?><p><?= e($subtitulo) ?></p><?php endif; ?></div>
            <?php if ($acoes_cab !== '') echo '<div class="sl-cab-acoes">' . $acoes_cab . '</div>'; ?>
        </div>
        <?= flash_html() ?>
<?php
}

function flash_html(): string
{
    $ic = ['ok' => 'check-circle-fill', 'erro' => 'exclamation-octagon-fill', 'aviso' => 'exclamation-triangle-fill'];
    $cl = ['ok' => 'ok', 'erro' => 'erro', 'aviso' => 'atencao'];
    $h = '';
    foreach (pegar_flashes() as [$tipo, $msg]) {
        $h .= '<div class="sl-aviso ' . ($cl[$tipo] ?? 'ok') . '" role="' . ($tipo === 'erro' ? 'alert' : 'status') . '"><i class="bi bi-'
            . ($ic[$tipo] ?? 'info-circle-fill') . '"></i><span>' . e($msg) . '</span></div>';
    }
    return $h;
}

function rodape(): void
{
    ?>
    </main>
    <footer class="rodape">
        <div class="rodape-onda" aria-hidden="true"></div>
        <div class="largura rodape-grade">
            <div class="rodape-marca">
                <img src="assets/img/logo-branca.png" alt="EEEP Venceslau Vieira Batista" width="1400" height="451" loading="lazy">
                <p>Ensino médio integrado à educação profissional. Rede estadual de Escolas de Educação Profissional do Ceará.</p>
            </div>
            <nav class="rodape-col" aria-label="Declarações">
                <h3>Declarações <?= date('Y') ?></h3>
                <?php foreach ([['grid-1x2', 'Turmas', 'index.php'], ['file-earmark-text', 'Gerar Declarações', 'importar.php'], ['person-badge', 'Usuários', 'usuarios.php'], ['sliders', 'Configurações', 'configuracoes.php']] as [$ic, $r, $h]): ?>
                    <a href="<?= $h ?>"><span class="rd-i"><i class="bi bi-<?= $ic ?>"></i></span><?= $r ?></a>
                <?php endforeach; ?>
            </nav>
            <nav class="rodape-col" aria-label="Site da escola">
                <h3>Site da escola</h3>
                <?php foreach ([['house', 'Início', '#inicio'], ['building', 'A escola', '#escola'], ['mortarboard', 'Cursos', '#cursos'], ['clock-history', 'História', '#historia']] as [$ic, $r, $a]): ?>
                    <a href="https://eeepvenceslau.com.br/index.php<?= $a ?>" target="_blank" rel="noopener"><span class="rd-i"><i class="bi bi-<?= $ic ?>"></i></span><?= $r ?></a>
                <?php endforeach; ?>
            </nav>
            <nav class="rodape-col rodape-fale" aria-label="Fale com a escola">
                <h3>Fale com a escola</h3>
                <a href="https://www.google.com/maps/search/?api=1&amp;query=<?= rawurlencode('EEEP Venceslau Vieira Batista, Boa Viagem - CE') ?>" target="_blank" rel="noopener" title="Rua José Vieira da Costa, 1147 · Alto da Queiroz · Boa Viagem – CE"><span class="rd-i"><i class="bi bi-geo-alt"></i></span>Localização</a>
                <a href="mailto:eeepboaviagem@escola.ce.gov.br" title="eeepboaviagem@escola.ce.gov.br"><span class="rd-i"><i class="bi bi-envelope"></i></span>E-mail</a>
                <a href="tel:8531067662" title="(85) 3106-7662"><span class="rd-i"><i class="bi bi-telephone"></i></span>Contato</a>
                <div class="rodape-atend"><span class="rd-i"><i class="bi bi-clock"></i></span><div><small>Atendimento ao público</small><span>08h às 11h | 13h às 16h</span></div></div>
            </nav>
        </div>
        <div class="rodape-base">
            <div class="largura rodape-base-linha">
                <span>© <?= date('Y') ?> EEEP Venceslau Vieira Batista | Todos os direitos reservados.</span>
                <span class="rodape-dev">Desenvolvido por <a href="https://www.instagram.com/ruanmtu_/" target="_blank" rel="noopener">Ruan Uchoa</a></span>
            </div>
        </div>
    </footer>
</div>
<!-- confirmação de exclusão: qualquer botão com data-confirmar abre esta janela antes de enviar -->
<div class="modal fade sl-modal" id="janelaConfirma" tabindex="-1" aria-hidden="true"><div class="modal-dialog modal-dialog-centered"><div class="modal-content">
    <div class="modal-body"><div class="sl-modal-ic"><i class="bi bi-trash3"></i></div><h3 id="jcTitulo">Tem certeza?</h3><p id="jcTexto"></p></div>
    <div class="modal-footer"><button type="button" class="btn btn-light" data-bs-dismiss="modal">Cancelar</button><button type="button" class="btn btn-perigo cheio" id="jcOk">Excluir</button></div>
</div></div></div>
<script src="assets/vendor/bootstrap/bootstrap.bundle.min.js"></script>
<script>
(() => {
  /* procurar no menu */
  const sa = t => t.normalize('NFD').replace(/[̀-ͯ]/g, '').toLowerCase();
  const mf = document.getElementById('menuFiltro');
  mf && mf.addEventListener('input', () => { const q = sa(mf.value.trim());
    document.querySelectorAll('.mg-itens').forEach(g => { let algum = false;
      g.querySelectorAll('.mg-item').forEach(a => { const ok = !q || sa(a.textContent).includes(q); a.hidden = !ok; algum = algum || ok; });
      g.hidden = !algum; const t = g.previousElementSibling; if (t && t.classList.contains('mg-grupo')) t.hidden = !algum; }); });
  /* sair (envia com o token de segurança) */
  document.querySelectorAll('[data-sair]').forEach(a => a.addEventListener('click', e => { e.preventDefault(); document.getElementById('formSair').submit(); }));
  /* confirmação bonita (data-confirmar="texto"; data-titulo e data-botao opcionais) */
  let alvo = null; const jan = document.getElementById('janelaConfirma'), modal = jan && window.bootstrap ? new bootstrap.Modal(jan) : null;
  document.addEventListener('click', e => {
    const b = e.target.closest('[data-confirmar]'); if (!b || !modal || b.dataset.confirmado) return;
    e.preventDefault(); alvo = b;
    document.getElementById('jcTitulo').textContent = b.dataset.titulo || 'Tem certeza?';
    document.getElementById('jcTexto').textContent = b.dataset.confirmar;
    document.getElementById('jcOk').textContent = b.dataset.botao || 'Excluir';
    modal.show();
  });
  document.getElementById('jcOk').addEventListener('click', () => {
    if (!alvo) return; alvo.dataset.confirmado = '1'; modal.hide();
    if (alvo.form) { if (alvo.name) { const h = document.createElement('input'); h.type = 'hidden'; h.name = alvo.name; h.value = alvo.value; alvo.form.appendChild(h); } alvo.form.noValidate = true; alvo.form.submit(); } else if (alvo.href) location.href = alvo.href;
  });
})();
</script>
</body>
</html>
<?php
}

/** Tela de entrada (login e primeiro acesso), igual à da Seleção. $caixa = HTML do formulário. */
function tela_entrada(string $titulo, string $caixa): void
{ ?><!doctype html>
<html lang="pt-br">
<head>
<?php cabeca_html($titulo); ?>
<link href="<?= asset('assets/css/escola.css') ?>" rel="stylesheet">
<link href="<?= asset('assets/css/login.css') ?>" rel="stylesheet">
</head>
<body>
<main class="lx">
    <section class="lx-lado">
        <span class="lx-canto c1"></span><span class="lx-canto c2"></span><span class="lx-canto c3"></span><span class="lx-canto c4"></span>
        <a class="lx-marca" href="https://eeepvenceslau.com.br"><img src="assets/img/logo-branca.png" alt="EEEP Venceslau Vieira Batista" width="1400" height="451"></a>
        <div class="lx-texto">
            <h1>Todas as declarações num só lugar</h1>
            <p>Entre na sua conta para importar as médias da turma, conferir os dados de cada aluno e gerar as declarações prontas para imprimir.</p>
            <ul class="lx-recursos">
                <li><span><i class="bi bi-stars"></i></span><div><b>Ler com a IA</b><small>Boletins viram médias por disciplina</small></div></li>
                <li><span><i class="bi bi-table"></i></span><div><b>Conferência</b><small>Dados faltando aparecem em destaque</small></div></li>
                <li><span><i class="bi bi-file-earmark-word"></i></span><div><b>Declarações</b><small>Em PDF ou Word, no modelo da escola</small></div></li>
            </ul>
        </div>
    </section>
    <section class="lx-form">
        <div class="lx-topo-cel" aria-hidden="true">
            <span class="lx-tc-c c1"></span><span class="lx-tc-c c2"></span><span class="lx-tc-c c3"></span><span class="lx-tc-c c4"></span>
            <span class="lx-tc-marca"><img src="assets/img/logo-branca.png" alt="" width="1400" height="451"></span>
            <p class="lx-tc-tit">Declarações <?= date('Y') ?><br>num só lugar</p>
        </div>
        <?= $caixa ?>
    </section>
</main>
<script>
(function () {
    const s = document.getElementById("senha"), v = document.getElementById("verSenha");
    if (v && s) {
        v.addEventListener("click", () => { const m = s.type === "password"; s.type = m ? "text" : "password"; v.innerHTML = m ? '<i class="bi bi-eye-slash-fill"></i>' : '<i class="bi bi-eye-fill"></i>'; v.setAttribute("aria-pressed", m ? "true" : "false"); });
        s.addEventListener("keyup", e => { const c = document.getElementById("avisoCaps"); if (c) c.hidden = !(e.getModifierState && e.getModifierState("CapsLock")); });
    }
    const f = document.querySelector("form[data-entrar]"), bt = f && f.querySelector(".lx-entrar");
    if (f) {
        f.addEventListener("submit", e => {
            const vazio = [...f.querySelectorAll("input[required]")].find(c => !c.value.trim());
            if (vazio) { e.preventDefault(); vazio.focus(); vazio.parentElement.classList.add("falta"); return; }
            bt.disabled = true; bt.classList.add("enviando"); bt.querySelector("span").textContent = bt.dataset.enviando || "Entrando…";
        });
        f.querySelectorAll("input").forEach(c => c.addEventListener("input", () => c.parentElement.classList.remove("falta")));
        addEventListener("pageshow", e => { if (e.persisted) { bt.disabled = false; bt.classList.remove("enviando"); bt.querySelector("span").textContent = bt.dataset.texto || "Entrar"; } });
    }
    const tE = document.getElementById("telaEntrar"), tR = document.getElementById("telaEsqueci"), le = document.getElementById("linkEsqueci");
    if (le) {
        const mostrar = q => { tE.hidden = q; tR.hidden = !q; };
        le.addEventListener("click", e => { e.preventDefault(); mostrar(true); });
        document.getElementById("voltarLogin").addEventListener("click", () => mostrar(false));
    }
})();
</script>
</body>
</html>
<?php }

/** Aviso dentro da tela de entrada. */
function aviso_entrada(): string
{
    $cl = ['ok' => 'ok', 'erro' => 'erro', 'aviso' => 'atencao'];
    $ic = ['ok' => 'check-circle-fill', 'erro' => 'exclamation-octagon-fill', 'aviso' => 'info-circle-fill'];
    $h = '';
    foreach (pegar_flashes() as [$t, $m]) {
        $h .= '<div class="lx-aviso ' . ($cl[$t] ?? 'ok') . '" role="status"><i class="bi bi-' . ($ic[$t] ?? 'info-circle-fill') . '"></i><span>' . e($m) . '</span></div>';
    }
    return $h;
}
