<?php
declare(strict_types=1);

function topo(string $titulo, bool $menu = true): void
{
    $pagina = basename($_SERVER['SCRIPT_NAME'] ?? '');
    $ativo = fn(array $pgs) => in_array($pagina, $pgs, true) ? ' class="ativo"' : '';
    ?><!doctype html>
<html lang="pt-BR">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<meta name="robots" content="noindex, nofollow">
<title><?= e($titulo) ?> · Declarações</title>
<link rel="stylesheet" href="assets/style.css?v=1">
</head>
<body>
<?php if ($menu): ?>
<header class="barra">
  <a class="marca" href="index.php">Declarações <span>EEFTI Teresinha</span></a>
  <nav>
    <a href="index.php"<?= $ativo(['index.php', 'turma.php', 'aluno.php']) ?>>Turmas</a>
    <a href="importar.php"<?= $ativo(['importar.php']) ?>>Importar JSON</a>
    <a href="modelos.php"<?= $ativo(['modelos.php']) ?>>Modelos</a>
    <a href="configuracoes.php"<?= $ativo(['configuracoes.php']) ?>>Configurações</a>
    <form method="post" action="logout.php" class="sair"><?= csrf_campo() ?>
      <button type="submit" class="link"><?= e($_SESSION['usuario'] ?? '') ?> · Sair</button>
    </form>
  </nav>
</header>
<?php endif; ?>
<main class="<?= $menu ? 'conteudo' : 'conteudo estreito' ?>">
<?php foreach (pegar_flashes() as [$tipo, $msg]): ?>
  <div class="msg msg-<?= e($tipo) ?>"><?= e($msg) ?></div>
<?php endforeach;
}

function rodape(): void
{
    ?></main>
</body>
</html>
<?php
}
